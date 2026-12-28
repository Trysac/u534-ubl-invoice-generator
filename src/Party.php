<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator;

/**
 * The supplier or the customer of an invoice.
 */
final class Party
{
    /**
     * Creates a party.
     *
     * @param string $name the party name
     * @param null|string $id an optional identifier
     * @param null|string $street an optional street line
     * @param null|string $city an optional city
     * @param null|string $country an optional ISO 3166-1 alpha-2 country code
     */
    public function __construct(
        /** The party name. */
        public readonly string $name,
        /** The party identifier. */
        public readonly ?string $id = null,
        /** The street line. */
        public readonly ?string $street = null,
        /** The city. */
        public readonly ?string $city = null,
        /** The country code. */
        public readonly ?string $country = null,
    ) {}

    /**
     * Checks every field.
     *
     * @throws InvalidInvoice with the paths `name`, `id`, `street`, `city` and `country`
     */
    public function validate(): void
    {
        $problems = [];
        if (!Text::isValid($this->name, 200)) {
            $problems['name'] = 'name must be non-blank text of at most 200 bytes';
        }
        if (null !== $this->id && !Text::isValid($this->id, 50)) {
            $problems['id'] = 'id must be non-blank text of at most 50 bytes';
        }
        if (null !== $this->street && !Text::isValid($this->street, 200)) {
            $problems['street'] = 'street must be non-blank text of at most 200 bytes';
        }
        if (null !== $this->city && !Text::isValid($this->city, 200)) {
            $problems['city'] = 'city must be non-blank text of at most 200 bytes';
        }
        if (null !== $this->country && 1 !== preg_match('/^[A-Z]{2}$/D', $this->country)) {
            $problems['country'] = 'country must be two capital letters';
        }
        if ([] !== $problems) {
            throw new InvalidInvoice($problems);
        }
    }
}
