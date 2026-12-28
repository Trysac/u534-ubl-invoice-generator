<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator;

/**
 * Writes an invoice as UBL 2.1 XML in the element order the schema requires.
 *
 * @internal
 */
final class UblWriter
{
    private \DOMDocument $doc;

    private function __construct(private readonly Invoice $invoice, private readonly Totals $totals)
    {
        $this->doc = new \DOMDocument('1.0', 'UTF-8');
        $this->doc->formatOutput = true;
    }

    /**
     * Writes the document.
     */
    public static function write(Invoice $invoice, Totals $totals): string
    {
        return new self($invoice, $totals)->render();
    }

    private function render(): string
    {
        $inv = $this->invoice;
        $t = $this->totals;
        $root = $this->doc->createElementNS(Invoice::NS_INVOICE, 'Invoice');
        if (!$root instanceof \DOMElement) {
            throw new \LogicException('the XML root could not be created');
        }
        $this->doc->appendChild($root);
        $root->setAttributeNS(Invoice::NS_XMLNS, 'xmlns:cac', Invoice::NS_CAC);
        $root->setAttributeNS(Invoice::NS_XMLNS, 'xmlns:cbc', Invoice::NS_CBC);
        $this->el($root, 'cbc:UBLVersionID', '2.1');
        $this->el($root, 'cbc:ID', $inv->id);
        $this->el($root, 'cbc:IssueDate', $inv->issueDate);
        $this->el($root, 'cbc:InvoiceTypeCode', '380');
        $this->el($root, 'cbc:DocumentCurrencyCode', $inv->currency);
        $this->party($this->el($root, 'cac:AccountingSupplierParty'), $inv->supplier);
        $this->party($this->el($root, 'cac:AccountingCustomerParty'), $inv->customer);
        foreach ($inv->allowanceCharges as $charge) {
            $this->allowanceCharge($root, $charge, true);
        }
        $taxTotal = $this->el($root, 'cac:TaxTotal');
        $this->amount($taxTotal, 'cbc:TaxAmount', $t->taxTotal);
        foreach ($t->subtotals as $subtotal) {
            $node = $this->el($taxTotal, 'cac:TaxSubtotal');
            $this->amount($node, 'cbc:TaxableAmount', $subtotal['taxable']);
            $this->amount($node, 'cbc:TaxAmount', $subtotal['tax']);
            $this->taxCategory($node, 'cac:TaxCategory', $subtotal['category'], $subtotal['rate']);
        }
        $monetary = $this->el($root, 'cac:LegalMonetaryTotal');
        $this->amount($monetary, 'cbc:LineExtensionAmount', $t->lineExtension);
        $this->amount($monetary, 'cbc:TaxExclusiveAmount', $t->taxExclusive);
        $this->amount($monetary, 'cbc:TaxInclusiveAmount', $t->taxInclusive);
        $this->amount($monetary, 'cbc:AllowanceTotalAmount', $t->allowanceTotal);
        $this->amount($monetary, 'cbc:ChargeTotalAmount', $t->chargeTotal);
        $this->amount($monetary, 'cbc:PayableAmount', $t->payable);
        foreach ($inv->lines as $i => $line) {
            if (isset($t->lineDetails[$i])) {
                $this->line($root, $line, $i + 1, $t->lineDetails[$i]);
            }
        }
        $xml = $this->doc->saveXML();
        if (false === $xml) {
            throw new \LogicException('the XML document could not be serialized');
        }

        return $xml;
    }

    /**
     * @param array{net: int, quantity: int, price: int, rate: int} $detail
     */
    private function line(\DOMElement $root, Line $line, int $number, array $detail): void
    {
        $node = $this->el($root, 'cac:InvoiceLine');
        $this->el($node, 'cbc:ID', (string) $number);
        $this->el($node, 'cbc:InvoicedQuantity', Decimal::format($detail['quantity'], 0), ['unitCode' => $line->unitCode]);
        $this->amount($node, 'cbc:LineExtensionAmount', $detail['net']);
        foreach ($line->allowanceCharges as $charge) {
            $this->allowanceCharge($node, $charge, false);
        }
        $item = $this->el($node, 'cac:Item');
        $this->el($item, 'cbc:Name', $line->description);
        $this->taxCategory($item, 'cac:ClassifiedTaxCategory', $line->tax->category, $detail['rate']);
        $price = $this->el($node, 'cac:Price');
        $this->el($price, 'cbc:PriceAmount', Decimal::format($detail['price'], 2), ['currencyID' => $this->invoice->currency]);
    }

    private function allowanceCharge(\DOMElement $parent, AllowanceCharge $charge, bool $withTax): void
    {
        $node = $this->el($parent, 'cac:AllowanceCharge');
        $this->el($node, 'cbc:ChargeIndicator', $charge->isCharge ? 'true' : 'false');
        $this->el($node, 'cbc:AllowanceChargeReason', $charge->reason);
        $this->amount($node, 'cbc:Amount', $charge->minorUnits());
        if ($withTax && null !== $charge->tax) {
            $this->taxCategory($node, 'cac:TaxCategory', $charge->tax->category, $charge->tax->rateUnits());
        }
    }

    private function party(\DOMElement $parent, Party $party): void
    {
        $node = $this->el($parent, 'cac:Party');
        if (null !== $party->id) {
            $this->el($this->el($node, 'cac:PartyIdentification'), 'cbc:ID', $party->id);
        }
        $this->el($this->el($node, 'cac:PartyName'), 'cbc:Name', $party->name);
        if (null !== $party->street || null !== $party->city || null !== $party->country) {
            $address = $this->el($node, 'cac:PostalAddress');
            if (null !== $party->street) {
                $this->el($address, 'cbc:StreetName', $party->street);
            }
            if (null !== $party->city) {
                $this->el($address, 'cbc:CityName', $party->city);
            }
            if (null !== $party->country) {
                $this->el($this->el($address, 'cac:Country'), 'cbc:IdentificationCode', $party->country);
            }
        }
    }

    private function taxCategory(\DOMElement $parent, string $name, string $category, int $rate): void
    {
        $node = $this->el($parent, $name);
        $this->el($node, 'cbc:ID', $category);
        $this->el($node, 'cbc:Percent', Decimal::format($rate, 2));
        $this->el($this->el($node, 'cac:TaxScheme'), 'cbc:ID', 'VAT');
    }

    private function amount(\DOMElement $parent, string $name, int $minor): void
    {
        $this->el($parent, $name, Decimal::minor($minor), ['currencyID' => $this->invoice->currency]);
    }

    /**
     * @param array<string, string> $attributes
     */
    private function el(\DOMElement $parent, string $name, ?string $text = null, array $attributes = []): \DOMElement
    {
        $node = $this->doc->createElementNS(str_starts_with($name, 'cac:') ? Invoice::NS_CAC : Invoice::NS_CBC, $name);
        if (!$node instanceof \DOMElement) {
            throw new \LogicException('the XML element could not be created');
        }
        if (null !== $text) {
            $node->appendChild($this->doc->createTextNode($text));
        }
        foreach ($attributes as $key => $value) {
            $node->setAttribute($key, $value);
        }
        $parent->appendChild($node);

        return $node;
    }
}
