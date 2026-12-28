<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator;

/**
 * The computed amounts of an invoice, all in minor units (hundredths).
 */
final class Totals
{
    /** Largest net amount of one line in minor units. */
    public const MAX_NET = 1_000_000_000_000_000;

    /**
     * @param list<array{net: int, quantity: int, price: int, rate: int}> $lineDetails
     * @param list<array{category: string, rate: int, taxable: int, tax: int}> $subtotals
     */
    private function __construct(
        /** Sum of the net amounts of the lines. */
        public readonly int $lineExtension,
        /** Sum of the document allowances. */
        public readonly int $allowanceTotal,
        /** Sum of the document charges. */
        public readonly int $chargeTotal,
        /** Amount without tax. */
        public readonly int $taxExclusive,
        /** Sum of the tax subtotals. */
        public readonly int $taxTotal,
        /** Amount with tax. */
        public readonly int $taxInclusive,
        /** Amount to pay. */
        public readonly int $payable,
        /** @var list<array{net: int, quantity: int, price: int, rate: int}> per-line values */
        public readonly array $lineDetails,
        /** @var list<array{category: string, rate: int, taxable: int, tax: int}> subtotals ordered by category and rate */
        public readonly array $subtotals,
    ) {}

    /**
     * Computes the totals; every line is rounded half up to 2 decimals, then tax is computed per category and rate.
     *
     * @param list<Line> $lines the lines
     * @param list<AllowanceCharge> $charges the document allowances and charges
     *
     * @throws InvalidInvoice when a value is malformed, too large or negative
     */
    public static function calculate(array $lines, array $charges): self
    {
        /** @var array<string, array{category: string, rate: int, taxable: int}> $groups */
        $groups = [];
        $details = [];
        $lineSum = 0;
        foreach ($lines as $i => $line) {
            try {
                $detail = self::lineDetail($line);
            } catch (InvalidInvoice $e) {
                throw $e->prefixed('lines[' . $i . ']');
            }
            $details[] = $detail;
            $lineSum += $detail['net'];
            $key = \sprintf('%s|%07d', $line->tax->category, $detail['rate']);
            $groups[$key] ??= ['category' => $line->tax->category, 'rate' => $detail['rate'], 'taxable' => 0];
            $groups[$key]['taxable'] += $detail['net'];
        }

        $allowTotal = 0;
        $chargeTotal = 0;
        foreach ($charges as $j => $charge) {
            try {
                $minor = $charge->minorUnits();
                $tax = $charge->tax;
                if (null === $tax) {
                    throw InvalidInvoice::single('tax', 'a tax is required on document allowances and charges');
                }

                try {
                    $rate = $tax->rateUnits();
                } catch (InvalidInvoice $e) {
                    throw $e->prefixed('tax');
                }
            } catch (InvalidInvoice $e) {
                throw $e->prefixed('allowanceCharges[' . $j . ']');
            }
            $key = \sprintf('%s|%07d', $tax->category, $rate);
            $groups[$key] ??= ['category' => $tax->category, 'rate' => $rate, 'taxable' => 0];
            if ($charge->isCharge) {
                $chargeTotal += $minor;
                $groups[$key]['taxable'] += $minor;
            } else {
                $allowTotal += $minor;
                $groups[$key]['taxable'] -= $minor;
            }
        }

        ksort($groups);
        $subtotals = [];
        $taxTotal = 0;
        foreach ($groups as $group) {
            if ($group['taxable'] < 0) {
                throw InvalidInvoice::single('allowanceCharges', 'allowances exceed the taxable amount of a tax category');
            }
            $tax = Decimal::mulDiv($group['taxable'], $group['rate'], 1_000_000);
            if (null === $tax) {
                throw InvalidInvoice::single('amount', 'amount is too large');
            }
            $subtotals[] = ['category' => $group['category'], 'rate' => $group['rate'], 'taxable' => $group['taxable'], 'tax' => $tax];
            $taxTotal += $tax;
        }

        $taxExclusive = $lineSum - $allowTotal + $chargeTotal;
        $taxInclusive = $taxExclusive + $taxTotal;

        return new self($lineSum, $allowTotal, $chargeTotal, $taxExclusive, $taxTotal, $taxInclusive, $taxInclusive, $details, $subtotals);
    }

    /**
     * @return array{net: int, quantity: int, price: int, rate: int}
     */
    private static function lineDetail(Line $line): array
    {
        $quantity = $line->quantityUnits();
        $price = $line->priceUnits();
        $rate = $line->rateUnits();
        $net = Decimal::mulDiv($quantity, $price, 1_000_000);
        if (null === $net || $net > self::MAX_NET) {
            throw InvalidInvoice::single('amount', 'amount is too large');
        }
        foreach ($line->allowanceCharges as $j => $charge) {
            try {
                $minor = $charge->minorUnits();
            } catch (InvalidInvoice $e) {
                throw $e->prefixed('allowanceCharges[' . $j . ']');
            }
            $net += $charge->isCharge ? $minor : -$minor;
        }
        if ($net < 0) {
            throw InvalidInvoice::single('allowanceCharges', 'allowances exceed the line amount');
        }

        return ['net' => $net, 'quantity' => $quantity, 'price' => $price, 'rate' => $rate];
    }
}
