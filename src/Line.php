<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator;

/**
 * One invoice line: an item, a quantity, a unit price and a tax.
 */
final class Line
{
    /** Maximum allowances and charges on one line. */
    public const MAX_ALLOWANCE_CHARGES = 100;

    /**
     * Creates a line.
     *
     * @param string $description the item name
     * @param string|int $quantity a decimal string with at most 4 decimals, or a whole integer
     * @param string|int $price a decimal string with at most 4 decimals, or an integer of minor units
     * @param Tax $tax the tax of the line
     * @param list<AllowanceCharge> $allowanceCharges allowances and charges of the line
     * @param string $unitCode the UN/ECE Rec 20 unit code
     */
    public function __construct(
        /** The item name. */
        public readonly string $description,
        /** The quantity. */
        public readonly string|int $quantity,
        /** The unit price. */
        public readonly string|int $price,
        /** The tax of the line. */
        public readonly Tax $tax,
        /** @var list<AllowanceCharge> the allowances and charges of the line */
        public readonly array $allowanceCharges = [],
        /** The unit code. */
        public readonly string $unitCode = 'C62',
    ) {}

    /**
     * Returns the quantity in Decimal units.
     *
     * @throws InvalidInvoice with the path `quantity`
     */
    public function quantityUnits(): int
    {
        $decimal = Decimal::parse($this->quantity, false, 4);
        if (null === $decimal || $decimal->units <= 0) {
            throw InvalidInvoice::single('quantity', 'quantity must be greater than zero with at most 4 decimals');
        }

        return $decimal->units;
    }

    /**
     * Returns the unit price in Decimal units.
     *
     * @throws InvalidInvoice with the path `price`
     */
    public function priceUnits(): int
    {
        $decimal = Decimal::parse($this->price, true, 4);
        if (null === $decimal) {
            throw InvalidInvoice::single('price', 'price must be a non-negative decimal with at most 4 decimals');
        }

        return $decimal->units;
    }

    /**
     * Returns the tax rate in Decimal units.
     *
     * @throws InvalidInvoice with the path `tax.rate`
     */
    public function rateUnits(): int
    {
        try {
            return $this->tax->rateUnits();
        } catch (InvalidInvoice $e) {
            throw $e->prefixed('tax');
        }
    }

    /**
     * Checks every field of the line.
     *
     * @throws InvalidInvoice with the paths of every problem
     */
    public function validate(): void
    {
        $problems = [];
        if (!Text::isValid($this->description, 200)) {
            $problems['description'] = 'description must be non-blank text of at most 200 bytes';
        }
        $problems += InvalidInvoice::capture(fn(): int => $this->quantityUnits());
        $problems += InvalidInvoice::capture(fn(): int => $this->priceUnits());
        $problems += InvalidInvoice::capture(fn() => $this->tax->validate(), 'tax');
        if (1 !== preg_match('/^[A-Za-z0-9]{1,3}$/D', $this->unitCode)) {
            $problems['unitCode'] = 'unitCode must be one to three letters or digits';
        }
        if (\count($this->allowanceCharges) > self::MAX_ALLOWANCE_CHARGES) {
            $problems['allowanceCharges'] = 'too many allowances and charges on the line';
        } else {
            foreach ($this->allowanceCharges as $j => $charge) {
                $problems += InvalidInvoice::capture(fn() => $charge->validate(false), 'allowanceCharges[' . $j . ']');
            }
        }
        if ([] !== $problems) {
            throw new InvalidInvoice($problems);
        }
    }
}
