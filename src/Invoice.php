<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator;

/**
 * A validated invoice. Create it with Builder::build().
 */
final class Invoice
{
    /** Namespace of the Invoice root element. */
    public const NS_INVOICE = 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2';

    /** Namespace of the common aggregate components. */
    public const NS_CAC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';

    /** Namespace of the common basic components. */
    public const NS_CBC = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    /** Namespace of XML namespace declarations. */
    public const NS_XMLNS = 'http://www.w3.org/2000/xmlns/';

    /**
     * Creates an invoice from validated values.
     *
     * @internal use Builder::build(), which validates the values
     *
     * @param list<Line> $lines
     * @param list<AllowanceCharge> $allowanceCharges
     */
    public function __construct(
        /** The invoice number. */
        public readonly string $id,
        /** The issue date, YYYY-MM-DD. */
        public readonly string $issueDate,
        /** The ISO currency code. */
        public readonly string $currency,
        /** The supplier. */
        public readonly Party $supplier,
        /** The customer. */
        public readonly Party $customer,
        /** @var list<Line> the lines */
        public readonly array $lines,
        /** @var list<AllowanceCharge> the document allowances and charges */
        public readonly array $allowanceCharges,
    ) {}

    /**
     * Computes the totals of the invoice.
     *
     * @throws InvalidInvoice when a value is malformed
     */
    public function totals(): Totals
    {
        return Totals::calculate($this->lines, $this->allowanceCharges);
    }

    /**
     * Writes the invoice as a UBL 2.1 XML document; the same invoice always gives the same bytes.
     *
     * @throws InvalidInvoice when a value is malformed
     */
    public function toXml(): string
    {
        return UblWriter::write($this, $this->totals());
    }
}
