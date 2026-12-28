<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator;

/**
 * Collects the parts of an invoice and validates them all at once in build().
 */
final class Builder
{
    /** Maximum number of lines of one invoice. */
    public const MAX_LINES = 1000;

    /** Maximum number of document allowances and charges. */
    public const MAX_ALLOWANCE_CHARGES = 100;

    private ?string $id = null;
    private ?string $issueDate = null;
    private ?string $currency = null;
    private ?Party $supplier = null;
    private ?Party $customer = null;

    /** @var list<Line> */
    private array $lines = [];

    /** @var list<AllowanceCharge> */
    private array $allowanceCharges = [];

    /**
     * Sets the invoice number.
     */
    public function id(string $id): self
    {
        $this->id = $id;

        return $this;
    }

    /**
     * Sets the issue date as YYYY-MM-DD; the clock is never read.
     */
    public function issueDate(string $issueDate): self
    {
        $this->issueDate = $issueDate;

        return $this;
    }

    /**
     * Sets the ISO 4217 currency code, three capital letters.
     */
    public function currency(string $currency): self
    {
        $this->currency = $currency;

        return $this;
    }

    /**
     * Sets the supplier.
     */
    public function supplier(Party $supplier): self
    {
        $this->supplier = $supplier;

        return $this;
    }

    /**
     * Sets the customer.
     */
    public function customer(Party $customer): self
    {
        $this->customer = $customer;

        return $this;
    }

    /**
     * Adds a line.
     *
     * @throws InvalidInvoice with the path `lines` when the maximum is exceeded
     */
    public function addLine(Line $line): self
    {
        if (\count($this->lines) >= self::MAX_LINES) {
            throw InvalidInvoice::single('lines', 'too many lines');
        }
        $this->lines[] = $line;

        return $this;
    }

    /**
     * Adds a document allowance or charge; it needs a tax.
     *
     * @throws InvalidInvoice with the path `allowanceCharges` when the maximum is exceeded
     */
    public function addAllowanceCharge(AllowanceCharge $charge): self
    {
        if (\count($this->allowanceCharges) >= self::MAX_ALLOWANCE_CHARGES) {
            throw InvalidInvoice::single('allowanceCharges', 'too many allowances and charges');
        }
        $this->allowanceCharges[] = $charge;

        return $this;
    }

    /**
     * Validates everything and returns the invoice.
     *
     * @throws InvalidInvoice with every problem found, not only the first
     */
    public function build(): Invoice
    {
        $id = $this->id;
        $date = $this->issueDate;
        $currency = $this->currency;
        $supplier = $this->supplier;
        $customer = $this->customer;
        $problems = [];
        if (null === $id || !Text::isValid($id, 50)) {
            $problems['id'] = 'id must be non-blank text of at most 50 bytes';
        }
        if (null === $date || !self::isDate($date)) {
            $problems['issueDate'] = 'issueDate must be a valid date as YYYY-MM-DD';
        }
        if (null === $currency || 1 !== preg_match('/^[A-Z]{3}$/D', $currency)) {
            $problems['currency'] = 'currency must be an ISO 4217 code of three capital letters';
        }
        $problems += self::party('supplier', $supplier);
        $problems += self::party('customer', $customer);
        if ([] === $this->lines) {
            $problems['lines'] = 'at least one line is required';
        }
        foreach ($this->lines as $i => $line) {
            $problems += InvalidInvoice::capture(fn() => $line->validate(), 'lines[' . $i . ']');
        }
        foreach ($this->allowanceCharges as $j => $charge) {
            $problems += InvalidInvoice::capture(fn() => $charge->validate(true), 'allowanceCharges[' . $j . ']');
        }
        if ([] === $problems) {
            $problems = InvalidInvoice::capture(fn(): Totals => Totals::calculate($this->lines, $this->allowanceCharges));
        }
        if ([] !== $problems || null === $id || null === $date || null === $currency || null === $supplier || null === $customer) {
            throw new InvalidInvoice($problems);
        }

        return new Invoice($id, $date, $currency, $supplier, $customer, $this->lines, $this->allowanceCharges);
    }

    /**
     * @return array<string, string>
     */
    private static function party(string $path, ?Party $party): array
    {
        if (null === $party) {
            return [$path => $path . ' is required'];
        }

        return InvalidInvoice::capture(fn() => $party->validate(), $path);
    }

    private static function isDate(string $date): bool
    {
        return 1 === preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}
