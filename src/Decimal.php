<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator;

/**
 * Exact fixed-point decimal helpers on integers; floats are never used.
 */
final class Decimal
{
    /** Units per 1.0 (four decimal digits). */
    public const SCALE = 10000;

    /** Largest integer accepted as minor units. */
    public const MAX_MINOR = 999_999_999;

    /** Largest integer accepted as a whole quantity or rate. */
    public const MAX_WHOLE = 9_999_999;

    private function __construct(
        /** The value multiplied by SCALE. */
        public readonly int $units,
    ) {}

    /**
     * Parses a non-negative decimal.
     *
     * @param string|int $value a decimal string, or an integer (minor units when $minor is true, whole units otherwise)
     * @param bool $minor whether an integer is read as minor units (hundredths)
     * @param int $maxScale the maximum number of decimals of a string, from 1 to 4
     *
     * @return null|self the value, or null when the input is malformed or out of range
     */
    public static function parse(string|int $value, bool $minor, int $maxScale): ?self
    {
        if (\is_int($value)) {
            if ($value < 0 || $value > ($minor ? self::MAX_MINOR : self::MAX_WHOLE)) {
                return null;
            }

            return new self($value * ($minor ? 100 : self::SCALE));
        }
        if (1 !== preg_match('/^(\d{1,7})(?:\.(\d{1,' . $maxScale . '}))?$/D', $value, $m)) {
            return null;
        }
        $fraction = $m[2] ?? '';

        return new self(((int) ($m[1] ?? 0)) * self::SCALE + (int) str_pad($fraction, 4, '0'));
    }

    /**
     * Computes round-half-up(a * b / divisor) for non-negative integers.
     *
     * @return null|int the result, or null when an intermediate value overflows
     */
    public static function mulDiv(int $a, int $b, int $divisor): ?int
    {
        if ($a > 0 && $b > intdiv(\PHP_INT_MAX, $a)) {
            return null;
        }
        $product = $a * $b;
        $half = intdiv($divisor, 2);
        if ($product > \PHP_INT_MAX - $half) {
            return null;
        }
        $rounded = $product + $half;

        return intdiv($rounded, $divisor);
    }

    /**
     * Formats a value in SCALE units with at least $minDecimals and at most four decimals.
     */
    public static function format(int $units, int $minDecimals): string
    {
        $fraction = rtrim(\sprintf('%04d', $units % self::SCALE), '0');
        if (\strlen($fraction) < $minDecimals) {
            $fraction = str_pad($fraction, $minDecimals, '0');
        }
        $whole = (string) intdiv($units, self::SCALE);

        return '' === $fraction ? $whole : $whole . '.' . $fraction;
    }

    /**
     * Formats non-negative minor units (hundredths) with exactly two decimals.
     */
    public static function minor(int $minor): string
    {
        return \sprintf('%d.%02d', intdiv($minor, 100), $minor % 100);
    }
}
