<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator;

/**
 * Validation of free text that will be written into the XML document.
 */
final class Text
{
    /**
     * Tells whether the text is non-blank, valid UTF-8, free of characters XML 1.0 forbids, and short enough.
     *
     * @param string $value the text to check
     * @param int $maxBytes the maximum length in bytes
     */
    public static function isValid(string $value, int $maxBytes): bool
    {
        if ('' === trim($value) || \strlen($value) > $maxBytes) {
            return false;
        }

        return 1 === preg_match('/^[\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]+$/uD', $value);
    }
}
