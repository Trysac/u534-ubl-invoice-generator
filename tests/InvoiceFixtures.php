<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator\Tests;

use Trysac\UblInvoiceGenerator\AllowanceCharge;
use Trysac\UblInvoiceGenerator\Builder;
use Trysac\UblInvoiceGenerator\Invoice;
use Trysac\UblInvoiceGenerator\Line;
use Trysac\UblInvoiceGenerator\Party;
use Trysac\UblInvoiceGenerator\Tax;

/**
 * The invoices behind the files of tests/fixtures/ubl, with invented parties.
 *
 * @internal
 */
final class InvoiceFixtures
{
    public static function byName(string $name): Invoice
    {
        return match ($name) {
            'simple' => self::simple(),
            'two-taxes' => self::twoTaxes(),
            default => self::allowance(),
        };
    }

    public static function simple(): Invoice
    {
        return new Builder()->id('INV-001')->issueDate('2026-01-15')->currency('PEN')
            ->supplier(new Party('Acme Andina SAC', '20000000001', 'Av. Ejemplo 123', 'Lima', 'PE'))
            ->customer(new Party('Cliente Demo SA'))
            ->addLine(new Line('Widget', '2', '50.00', new Tax(18)))
            ->build()
        ;
    }

    public static function twoTaxes(): Invoice
    {
        return new Builder()->id('INV-002')->issueDate('2026-01-15')->currency('EUR')
            ->supplier(new Party('Acme Andina SAC'))
            ->customer(new Party('Cliente Demo SA'))
            ->addLine(new Line('Widget', '1', '10.00', new Tax(18)))
            ->addLine(new Line('Book', '3', '5.00', new Tax(0)))
            ->build()
        ;
    }

    public static function allowance(): Invoice
    {
        return new Builder()->id('INV-003')->issueDate('2026-01-15')->currency('PEN')
            ->supplier(new Party('Acme Andina SAC'))
            ->customer(new Party('Cliente Demo SA'))
            ->addLine(new Line('Widget', '1', '100.00', new Tax(18)))
            ->addAllowanceCharge(AllowanceCharge::allowance('10.00', 'Discount', new Tax(18)))
            ->build()
        ;
    }
}
