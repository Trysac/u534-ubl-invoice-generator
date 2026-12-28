<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Validates the generated invoices against the official UBL 2.1 schema; runs only in CI.
 *
 * @internal
 */
#[Group('conformance')]
final class ConformanceTest extends TestCase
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

    #[DataProvider('fixtureNames')]
    public function testGeneratedInvoiceIsSchemaValid(string $name): void
    {
        $dir = getenv('UBL_DIR');
        $base = false === $dir || '' === $dir ? \dirname(__DIR__) . '/build/ubl-2.1' : $dir;
        $xsd = $base . '/xsd/maindoc/UBL-Invoice-2.1.xsd';
        if (!is_file($xsd)) {
            self::markTestSkipped('UBL-Invoice-2.1.xsd is not present; run ci/conformance-setup.sh first');
        }
        libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        $doc->loadXML(InvoiceFixtures::byName($name)->toXml());
        $valid = $doc->schemaValidate($xsd);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        self::assertTrue($valid, [] === $errors ? 'invalid' : trim($errors[0]->message));
    }
}
