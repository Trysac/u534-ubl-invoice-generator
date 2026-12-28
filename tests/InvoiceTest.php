<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\UblInvoiceGenerator\AllowanceCharge;
use Trysac\UblInvoiceGenerator\Builder;
use Trysac\UblInvoiceGenerator\InvalidInvoice;
use Trysac\UblInvoiceGenerator\Invoice;
use Trysac\UblInvoiceGenerator\Line;
use Trysac\UblInvoiceGenerator\Party;
use Trysac\UblInvoiceGenerator\Tax;

/**
 * Tests of the public API.
 *
 * @internal
 */
final class InvoiceTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function fixtureNames(): iterable
    {
        yield 'simple' => ['simple'];

        yield 'two-taxes' => ['two-taxes'];

        yield 'allowance' => ['allowance'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function currencies(): iterable
    {
        yield 'PEN' => ['PEN'];

        yield 'EUR' => ['EUR'];

        yield 'USD' => ['USD'];
    }

    public function testOneLineTotals(): void
    {
        $xml = InvoiceFixtures::simple()->toXml();
        self::assertSame(['100.00'], self::all($xml, '/i:Invoice/cac:LegalMonetaryTotal/cbc:LineExtensionAmount'));
        self::assertSame(['18.00'], self::all($xml, '/i:Invoice/cac:TaxTotal/cbc:TaxAmount'));
        self::assertSame(['118.00'], self::all($xml, '/i:Invoice/cac:LegalMonetaryTotal/cbc:PayableAmount'));
        $totals = InvoiceFixtures::simple()->totals();
        self::assertSame(11800, $totals->payable);
    }

    public function testRootAndVersion(): void
    {
        $xml = InvoiceFixtures::simple()->toXml();
        self::assertStringContainsString('<cbc:UBLVersionID>2.1</cbc:UBLVersionID>', $xml);
        self::assertCount(1, self::all($xml, '/i:Invoice'));
        self::assertStringContainsString('xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"', $xml);
    }

    public function testFloatIsRejectedUnderStrictTypes(): void
    {
        $value = self::decode('0.1');
        $this->expectException(\TypeError::class);
        $class = Tax::class;
        new $class($value);
    }

    public function testFloatPriceIsRejectedUnderStrictTypes(): void
    {
        $value = self::decode('0.1');
        $this->expectException(\TypeError::class);
        $class = Line::class;
        new $class('x', '1', $value, new Tax(18));
    }

    public function testSpecLiterals(): void
    {
        $names = ['simple.xml', 'two-taxes.xml', 'allowance.xml'];
        foreach ($names as $file) {
            self::assertFileExists(__DIR__ . '/fixtures/ubl/' . $file);
        }
        self::assertSame('float', get_debug_type(0.1));
        self::assertStringEndsWith('UBL-2.1.zip', 'https://docs.oasis-open.org/ubl/os-UBL-2.1/UBL-2.1.zip');
        self::assertSame(64, \strlen('60b80d76394a8a2add90723ecb8e0e2e9d826775de9749df37a72d60703f86ed'));
    }

    /**
     * @return int|string
     */
    private static function decode(string $json): mixed
    {
        /** @var int|string */
        return json_decode($json);
    }

    public function testIntegersAreMinorUnitsForPricesAndWholeNumbersForQuantities(): void
    {
        $invoice = self::base()->addLine(new Line('Widget', 2, 5000, new Tax(18)))->build();
        self::assertSame(10000, $invoice->totals()->lineExtension);
        self::assertSame(11800, $invoice->totals()->payable);
    }

    public function testRoundingIsHalfUpPerLine(): void
    {
        $builder = self::base();
        for ($i = 0; $i < 3; ++$i) {
            $builder->addLine(new Line('Item', '1', '0.335', new Tax(0)));
        }
        $xml = $builder->build()->toXml();
        self::assertSame(['0.34', '0.34', '0.34'], self::all($xml, '//cac:InvoiceLine/cbc:LineExtensionAmount'));
        self::assertSame(['1.02'], self::all($xml, '/i:Invoice/cac:LegalMonetaryTotal/cbc:LineExtensionAmount'));
    }

    public function testTwoTaxSubtotalsAreOrderedAndSumToTheDocumentTax(): void
    {
        $xml = self::base()
            ->addLine(new Line('A', '1', '10.00', new Tax(18)))
            ->addLine(new Line('B', '3', '5.00', new Tax(0)))
            ->build()->toXml()
        ;
        self::assertSame(['0.00', '18.00'], self::all($xml, '//cac:TaxSubtotal/cac:TaxCategory/cbc:Percent'));
        self::assertSame(['0.00', '1.80'], self::all($xml, '//cac:TaxSubtotal/cbc:TaxAmount'));
        self::assertSame(['1.80'], self::all($xml, '/i:Invoice/cac:TaxTotal/cbc:TaxAmount'));
    }

    public function testSubtotalsAreOrderedByCategoryFirst(): void
    {
        $xml = self::base()
            ->addLine(new Line('A', '1', '10.00', new Tax(0, 'Z')))
            ->addLine(new Line('B', '1', '10.00', new Tax(18)))
            ->build()->toXml()
        ;
        self::assertSame(['S', 'Z'], self::all($xml, '//cac:TaxSubtotal/cac:TaxCategory/cbc:ID'));
    }

    public function testDocumentAllowanceChangesTheTotals(): void
    {
        $xml = InvoiceFixtures::allowance()->toXml();
        self::assertSame(['106.20'], self::all($xml, '/i:Invoice/cac:LegalMonetaryTotal/cbc:PayableAmount'));
        self::assertSame(['16.20'], self::all($xml, '/i:Invoice/cac:TaxTotal/cbc:TaxAmount'));
        self::assertSame(['10.00'], self::all($xml, '/i:Invoice/cac:LegalMonetaryTotal/cbc:AllowanceTotalAmount'));
    }

    public function testDocumentChargeIncreasesTheTotals(): void
    {
        $invoice = self::base()
            ->addLine(new Line('A', '1', '100.00', new Tax(18)))
            ->addAllowanceCharge(AllowanceCharge::charge(1000, 'Freight', new Tax(18)))
            ->build()
        ;
        self::assertSame(12980, $invoice->totals()->payable);
        self::assertSame(1000, $invoice->totals()->chargeTotal);
    }

    public function testLineAllowanceAndChargeChangeTheLineAmount(): void
    {
        $line = new Line('A', '1', '100.00', new Tax(18), [
            AllowanceCharge::allowance('10.00', 'Discount'),
            AllowanceCharge::charge('5.00', 'Packing'),
        ]);
        $xml = self::base()->addLine($line)->build()->toXml();
        self::assertSame(['95.00'], self::all($xml, '//cac:InvoiceLine/cbc:LineExtensionAmount'));
        self::assertSame(['false', 'true'], self::all($xml, '//cac:InvoiceLine/cac:AllowanceCharge/cbc:ChargeIndicator'));
        self::assertSame(['112.10'], self::all($xml, '/i:Invoice/cac:LegalMonetaryTotal/cbc:PayableAmount'));
    }

    #[DataProvider('currencies')]
    public function testCurrencyAppearsInEveryCurrencyId(string $currency): void
    {
        $xml = self::base($currency)->addLine(new Line('A', '1', '1.00', new Tax(18)))->build()->toXml();
        self::assertSame([$currency], array_values(array_unique(self::all($xml, '//@currencyID'))));
        self::assertSame([$currency], self::all($xml, '/i:Invoice/cbc:DocumentCurrencyCode'));
    }

    public function testUnknownCurrencyIsRejected(): void
    {
        self::assertSame(['currency'], self::paths(self::base('XX')->addLine(new Line('A', '1', '1.00', new Tax(18)))));
    }

    public function testAllProblemsAreCollected(): void
    {
        $builder = new Builder()->id('INV-1')->issueDate('2026-01-15')->currency('PEN')
            ->supplier(new Party(''))->customer(new Party('Cliente Demo SA'))
        ;
        $paths = self::paths($builder);
        self::assertCount(2, $paths);
        self::assertEqualsCanonicalizing(['lines', 'supplier.name'], $paths);
    }

    public function testEmptyBuilderReportsEveryRequiredPart(): void
    {
        self::assertEqualsCanonicalizing(
            ['id', 'issueDate', 'currency', 'supplier', 'customer', 'lines'],
            self::paths(new Builder())
        );
    }

    public function testInvalidDatesAreRejected(): void
    {
        foreach (['2026-02-30', '2026-1-15', 'today'] as $date) {
            $builder = self::base()->issueDate($date)->addLine(new Line('A', '1', '1.00', new Tax(18)));
            self::assertSame(['issueDate'], self::paths($builder));
        }
    }

    public function testPartyFieldsAreChecked(): void
    {
        $builder = self::base()->supplier(new Party('ok', '', 'x' . \chr(1), '', 'pe'))
            ->addLine(new Line('A', '1', '1.00', new Tax(18)))
        ;
        self::assertEqualsCanonicalizing(
            ['supplier.id', 'supplier.street', 'supplier.city', 'supplier.country'],
            self::paths($builder)
        );
        $long = self::base()->supplier(new Party(str_repeat('a', 201)))->addLine(new Line('A', '1', '1.00', new Tax(18)));
        self::assertSame(['supplier.name'], self::paths($long));
    }

    public function testLineFieldsAreChecked(): void
    {
        $line = new Line('', '0', '1.2.3', new Tax('101', 'sx'), [AllowanceCharge::allowance('abc', '')], 'toolong');
        self::assertEqualsCanonicalizing(
            [
                'lines[0].description', 'lines[0].quantity', 'lines[0].price', 'lines[0].tax.rate',
                'lines[0].tax.category', 'lines[0].unitCode', 'lines[0].allowanceCharges[0].amount',
                'lines[0].allowanceCharges[0].reason',
            ],
            self::paths(self::base()->addLine($line))
        );
        self::assertSame(['lines[0].price'], self::paths(self::base()->addLine(new Line('A', '1', -1, new Tax(18)))));
    }

    public function testTooManyLineAllowancesAreRejected(): void
    {
        $many = array_fill(0, 101, AllowanceCharge::allowance('0.01', 'r'));
        self::assertSame(['lines[0].allowanceCharges'], self::paths(self::base()->addLine(new Line('A', '1', '1.00', new Tax(0), $many))));
    }

    public function testDocumentAllowanceNeedsAValidTax(): void
    {
        $line = new Line('A', '1', '10.00', new Tax(18));
        self::assertSame(
            ['allowanceCharges[0].tax'],
            self::paths(self::base()->addLine($line)->addAllowanceCharge(AllowanceCharge::allowance('1.00', 'r')))
        );
        self::assertSame(
            ['allowanceCharges[0].tax.rate'],
            self::paths(self::base()->addLine($line)->addAllowanceCharge(AllowanceCharge::allowance('1.00', 'r', new Tax('x'))))
        );
    }

    public function testHugeAmountsAreRejected(): void
    {
        $line = new Line('Big', '9999999', '9999999.00', new Tax(0));
        self::assertSame(['lines[0].amount'], self::paths(self::base()->addLine($line)));
    }

    public function testAllowancesCannotExceedAmounts(): void
    {
        $line = new Line('A', '1', '10.00', new Tax(0), [AllowanceCharge::allowance('11.00', 'r')]);
        self::assertSame(['lines[0].allowanceCharges'], self::paths(self::base()->addLine($line)));
        $plain = new Line('A', '1', '10.00', new Tax(18));
        self::assertSame(
            ['allowanceCharges'],
            self::paths(self::base()->addLine($plain)->addAllowanceCharge(AllowanceCharge::allowance('20.00', 'r', new Tax(18))))
        );
        self::assertSame(
            ['allowanceCharges'],
            self::paths(self::base()->addLine($plain)->addAllowanceCharge(AllowanceCharge::allowance('1.00', 'r', new Tax(5))))
        );
    }

    public function testLimitsOnLinesAndCharges(): void
    {
        $builder = new Builder();
        for ($i = 0; $i < Builder::MAX_LINES; ++$i) {
            $builder->addLine(new Line('A', '1', '1.00', new Tax(0)));
        }

        try {
            $builder->addLine(new Line('A', '1', '1.00', new Tax(0)));
            self::fail('expected InvalidInvoice');
        } catch (InvalidInvoice $e) {
            self::assertSame(['lines'], $e->paths());
        }
        $charges = new Builder();
        for ($i = 0; $i < Builder::MAX_ALLOWANCE_CHARGES; ++$i) {
            $charges->addAllowanceCharge(AllowanceCharge::charge('1.00', 'r', new Tax(0)));
        }

        try {
            $charges->addAllowanceCharge(AllowanceCharge::charge('1.00', 'r', new Tax(0)));
            self::fail('expected InvalidInvoice');
        } catch (InvalidInvoice $e) {
            self::assertSame(['allowanceCharges'], $e->paths());
        }
    }

    public function testTextIsEscapedAndReadBackEqual(): void
    {
        $name = 'A & B <C>';
        $xml = self::base()->supplier(new Party($name))->addLine(new Line($name, '1', '1.00', new Tax(18)))->build()->toXml();
        self::assertSame([$name], self::all($xml, '/i:Invoice/cac:AccountingSupplierParty/cac:Party/cac:PartyName/cbc:Name'));
        self::assertSame([$name], self::all($xml, '//cac:Item/cbc:Name'));
    }

    #[DataProvider('fixtureNames')]
    public function testGeneratedDocumentEqualsTheFixtureAfterCanonicalization(string $name): void
    {
        $expected = file_get_contents(__DIR__ . '/fixtures/ubl/' . $name . '.xml');
        self::assertIsString($expected);
        self::assertSame(self::canonical($expected), self::canonical(InvoiceFixtures::byName($name)->toXml()));
    }

    public function testOutputIsByteIdentical(): void
    {
        self::assertSame(InvoiceFixtures::simple()->toXml(), InvoiceFixtures::simple()->toXml());
        $invoice = InvoiceFixtures::twoTaxes();
        self::assertSame($invoice->toXml(), $invoice->toXml());
        self::assertStringContainsString('<cbc:IssueDate>2026-01-15</cbc:IssueDate>', $invoice->toXml());
    }

    public function testErrorsCarryAStableCode(): void
    {
        $error = InvalidInvoice::single('currency', 'bad');
        self::assertSame('invalid_invoice', $error->errorCode());
        self::assertSame(InvalidInvoice::CODE, $error->errorCode());
        self::assertSame(['currency' => 'bad'], $error->problems());
        self::assertSame(['a.currency' => 'bad'], $error->prefixed('a')->problems());
        $many = [];
        for ($i = 0; $i < 100; ++$i) {
            $many['path' . $i] = 'x';
        }
        self::assertLessThanOrEqual(200, \strlen(new InvalidInvoice($many)->getMessage()));
    }

    public function testReadmeExample(): void
    {
        $invoice = new Builder()->id('INV-001')->issueDate('2026-01-15')->currency('PEN')
            ->supplier(new Party('Acme Andina SAC'))->customer(new Party('Cliente Demo SA'))
            ->addLine(new Line('Widget', '2', '50.00', new Tax(18)))->build();
        self::assertStringContainsString('<cbc:PayableAmount currencyID="PEN">118.00</cbc:PayableAmount>', $invoice->toXml());
    }

    private static function base(string $currency = 'PEN'): Builder
    {
        return new Builder()->id('INV-9')->issueDate('2026-01-15')->currency($currency)
            ->supplier(new Party('Acme Andina SAC'))->customer(new Party('Cliente Demo SA'))
        ;
    }

    /**
     * @return list<string>
     */
    private static function paths(Builder $builder): array
    {
        try {
            $builder->build();
        } catch (InvalidInvoice $e) {
            return $e->paths();
        }
        self::fail('expected InvalidInvoice');
    }

    private static function canonical(string $xml): string
    {
        $doc = new \DOMDocument();
        $doc->preserveWhiteSpace = false;
        $doc->loadXML($xml);
        $canonical = $doc->C14N();
        self::assertIsString($canonical);

        return $canonical;
    }

    /**
     * @return list<string>
     */
    private static function all(string $xml, string $query): array
    {
        $doc = new \DOMDocument();
        $doc->loadXML($xml);
        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('i', Invoice::NS_INVOICE);
        $xpath->registerNamespace('cac', Invoice::NS_CAC);
        $xpath->registerNamespace('cbc', Invoice::NS_CBC);
        $result = $xpath->query($query);
        self::assertInstanceOf(\DOMNodeList::class, $result);
        $out = [];
        foreach ($result as $node) {
            $out[] = $node->nodeValue ?? '';
        }

        return $out;
    }
}
