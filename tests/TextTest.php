<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\UblInvoiceGenerator\Decimal;
use Trysac\UblInvoiceGenerator\Text;

/**
 * Tests of the text and decimal helpers.
 *
 * @internal
 */
final class TextTest extends TestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function texts(): iterable
    {
        yield 'plain' => ['A & B <C>', true];

        yield 'unicode' => ["Caf\u{e9} \u{1F600}", true];

        yield 'empty' => ['', false];

        yield 'blank' => ["  \t", false];

        yield 'control' => ["a\x01b", false];

        yield 'bad utf8' => ["\xC3\x28", false];

        yield 'too long' => [str_repeat('a', 201), false];

        yield 'max length' => [str_repeat('a', 200), true];
    }

    /**
     * @return iterable<string, array{int|string, bool, int, null|int}>
     */
    public static function parses(): iterable
    {
        yield 'whole' => ['2', false, 4, 20000];

        yield 'decimals' => ['0.335', true, 4, 3350];

        yield 'int minor' => [5000, true, 2, 500000];

        yield 'int whole' => [18, false, 2, 180000];

        yield 'too many decimals' => ['1.234', false, 2, null];

        yield 'negative' => ['-1', false, 4, null];

        yield 'negative int' => [-1, true, 2, null];

        yield 'junk' => ['1.2.3', false, 4, null];

        yield 'trailing newline' => ["1\n", false, 4, null];

        yield 'too big int' => [1_000_000_000, true, 2, null];

        yield 'too big whole' => [10_000_000, false, 2, null];

        yield 'too many digits' => ['12345678', false, 4, null];
    }

    #[DataProvider('texts')]
    public function testIsValid(string $text, bool $valid): void
    {
        self::assertSame($valid, Text::isValid($text, 200));
    }

    #[DataProvider('parses')]
    public function testParse(int|string $value, bool $minor, int $scale, ?int $units): void
    {
        self::assertSame($units, Decimal::parse($value, $minor, $scale)?->units);
    }

    public function testFormat(): void
    {
        self::assertSame('2', Decimal::format(20000, 0));
        self::assertSame('50.00', Decimal::format(500000, 2));
        self::assertSame('0.335', Decimal::format(3350, 2));
        self::assertSame('18.00', Decimal::format(180000, 2));
        self::assertSame('10.50', Decimal::format(105000, 2));
        self::assertSame('1.0000', Decimal::format(10000, 4));
        self::assertSame('0.05', Decimal::minor(5));
        self::assertSame('106.20', Decimal::minor(10620));
    }

    public function testMulDivRoundsHalfUpAndDetectsOverflow(): void
    {
        self::assertSame(34, Decimal::mulDiv(10000, 3350, 1_000_000));
        self::assertSame(1800, Decimal::mulDiv(10000, 180000, 1_000_000));
        self::assertNull(Decimal::mulDiv(\PHP_INT_MAX, 2, 1));
        self::assertNull(Decimal::mulDiv(\PHP_INT_MAX, 1, 10));
    }
}
