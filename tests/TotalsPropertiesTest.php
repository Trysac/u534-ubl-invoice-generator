<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\UblInvoiceGenerator\Builder;
use Trysac\UblInvoiceGenerator\Line;
use Trysac\UblInvoiceGenerator\Party;
use Trysac\UblInvoiceGenerator\Tax;

/**
 * Property test: totals match a simple integer reference computation.
 *
 * @internal
 */
final class TotalsPropertiesTest extends TestCase
{
    /**
     * @return iterable<string, array{list<array{int, int, int}>}>
     */
    public static function cases(): iterable
    {
        mt_srand(2026);
        $rates = [0, 5, 10, 18];
        for ($i = 0; $i < 40; ++$i) {
            $lines = [];
            $count = mt_rand(1, 6);
            for ($j = 0; $j < $count; ++$j) {
                $lines[] = [mt_rand(1, 20), mt_rand(0, 100000), $rates[mt_rand(0, 3)]];
            }

            yield 'case ' . $i => [$lines];
        }
    }

    /**
     * @param list<array{int, int, int}> $specs quantity, price in minor units, rate
     */
    #[DataProvider('cases')]
    public function testTotalsMatchTheReference(array $specs): void
    {
        $builder = new Builder()->id('P-1')->issueDate('2026-01-15')->currency('USD')
            ->supplier(new Party('Acme Andina SAC'))->customer(new Party('Cliente Demo SA'))
        ;
        $taxable = [];
        $sum = 0;
        foreach ($specs as [$quantity, $price, $rate]) {
            $builder->addLine(new Line('Item', $quantity, $price, new Tax($rate)));
            $net = $quantity * $price;
            $sum += $net;
            $taxable[$rate] = ($taxable[$rate] ?? 0) + $net;
        }
        $tax = 0;
        foreach ($taxable as $rate => $amount) {
            $tax += intdiv($amount * $rate + 50, 100);
        }
        $totals = $builder->build()->totals();
        self::assertSame($sum, $totals->lineExtension);
        self::assertSame($tax, $totals->taxTotal);
        self::assertSame($sum + $tax, $totals->payable);
        self::assertSame($tax, array_sum(array_column($totals->subtotals, 'tax')));
    }
}
