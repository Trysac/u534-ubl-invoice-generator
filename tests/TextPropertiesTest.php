<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\UblInvoiceGenerator\Decimal;
use Trysac\UblInvoiceGenerator\Text;

/**
 * Property tests of the helpers, with a fixed seed.
 *
 * @internal
 */
final class TextPropertiesTest extends TestCase
{
    /**
     * @return iterable<string, array{int}>
     */
    public static function units(): iterable
    {
        mt_srand(42);
        for ($i = 0; $i < 60; ++$i) {
            $value = mt_rand(0, 99_999_999) * 1000 + mt_rand(0, 999);

            yield 'units ' . $i => [$value];
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function printable(): iterable
    {
        mt_srand(7);
        for ($i = 0; $i < 40; ++$i) {
            $text = '';
            $length = mt_rand(1, 50);
            for ($j = 0; $j < $length; ++$j) {
                $text .= \chr(mt_rand(33, 126));
            }

            yield 'text ' . $i => [$text];
        }
    }

    #[DataProvider('units')]
    public function testFormatThenParseRoundTrips(int $units): void
    {
        self::assertSame($units, Decimal::parse(Decimal::format($units, 4), false, 4)?->units);
    }

    #[DataProvider('units')]
    public function testMinorFormatThenParseRoundTrips(int $units): void
    {
        $minor = intdiv($units, 100);
        self::assertSame($minor * 100, Decimal::parse(Decimal::minor($minor), true, 2)?->units);
    }

    #[DataProvider('printable')]
    public function testPrintableTextIsValidAndControlCharactersBreakIt(string $text): void
    {
        self::assertTrue(Text::isValid($text, 200));
        self::assertFalse(Text::isValid($text . \chr(1), 200));
        self::assertFalse(Text::isValid($text, \strlen($text) - 1));
    }
}
