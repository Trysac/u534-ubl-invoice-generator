<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator;

/**
 * A tax rate and category (scheme VAT). Country rules need their own profile.
 */
final class Tax
{
    /**
     * Creates a tax.
     *
     * @param string|int $rate the percentage, 0 to 100 with at most 2 decimals; an integer is a whole percent
     * @param string $category the UNCL5305 tax category code, one or two capital letters
     */
    public function __construct(
        /** The percentage rate. */
        public readonly string|int $rate,
        /** The tax category code. */
        public readonly string $category = 'S',
    ) {}

    /**
     * Returns the rate in Decimal units (percent times 10000).
     *
     * @throws InvalidInvoice with the path `rate` when the rate is malformed
     */
    public function rateUnits(): int
    {
        $decimal = Decimal::parse($this->rate, false, 2);
        if (null === $decimal || $decimal->units > 1_000_000) {
            throw InvalidInvoice::single('rate', 'rate must be between 0 and 100 with at most 2 decimals');
        }

        return $decimal->units;
    }

    /**
     * Checks the rate and the category.
     *
     * @throws InvalidInvoice with the paths `rate` and `category`
     */
    public function validate(): void
    {
        $problems = InvalidInvoice::capture(fn(): int => $this->rateUnits());
        if (1 !== preg_match('/^[A-Z]{1,2}$/D', $this->category)) {
            $problems['category'] = 'category must be one or two capital letters';
        }
        if ([] !== $problems) {
            throw new InvalidInvoice($problems);
        }
    }
}
