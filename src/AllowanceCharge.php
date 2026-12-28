<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator;

/**
 * An allowance (discount) or a charge on a line or on the whole document.
 */
final class AllowanceCharge
{
    /**
     * Creates an allowance or a charge.
     *
     * @param bool $isCharge true for a charge, false for an allowance
     * @param string|int $amount a decimal string with at most 2 decimals, or an integer of minor units
     * @param string $reason the reason text
     * @param null|Tax $tax the tax of the amount; required on the document, ignored on a line
     */
    public function __construct(
        /** Whether this is a charge. */
        public readonly bool $isCharge,
        /** The amount. */
        public readonly string|int $amount,
        /** The reason. */
        public readonly string $reason,
        /** The tax that applies to the amount. */
        public readonly ?Tax $tax = null,
    ) {}

    /**
     * Creates an allowance.
     */
    public static function allowance(string|int $amount, string $reason, ?Tax $tax = null): self
    {
        return new self(false, $amount, $reason, $tax);
    }

    /**
     * Creates a charge.
     */
    public static function charge(string|int $amount, string $reason, ?Tax $tax = null): self
    {
        return new self(true, $amount, $reason, $tax);
    }

    /**
     * Returns the amount in minor units.
     *
     * @throws InvalidInvoice with the path `amount` when the amount is malformed
     */
    public function minorUnits(): int
    {
        $decimal = Decimal::parse($this->amount, true, 2);
        if (null === $decimal) {
            throw InvalidInvoice::single('amount', 'amount must be a non-negative decimal with at most 2 decimals');
        }

        return intdiv($decimal->units, 100);
    }

    /**
     * Checks the amount, the reason and the tax.
     *
     * @throws InvalidInvoice with the paths of every problem
     */
    public function validate(bool $requireTax): void
    {
        $problems = InvalidInvoice::capture(fn(): int => $this->minorUnits());
        if (!Text::isValid($this->reason, 200)) {
            $problems['reason'] = 'reason must be non-blank text of at most 200 bytes';
        }
        $tax = $this->tax;
        if (null === $tax) {
            if ($requireTax) {
                $problems['tax'] = 'a tax is required on document allowances and charges';
            }
        } else {
            $problems += InvalidInvoice::capture(fn() => $tax->validate(), 'tax');
        }
        if ([] !== $problems) {
            throw new InvalidInvoice($problems);
        }
    }
}
