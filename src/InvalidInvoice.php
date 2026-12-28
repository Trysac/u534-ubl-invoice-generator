<?php

declare(strict_types=1);

namespace Trysac\UblInvoiceGenerator;

/**
 * Thrown when an invoice is not valid; it carries every problem found, keyed by path.
 */
final class InvalidInvoice extends \InvalidArgumentException
{
    /** Stable machine-readable code of this error. */
    public const CODE = 'invalid_invoice';

    /**
     * Creates the error from its problems.
     *
     * @param array<string, string> $problems the problems, keyed by the path of the offending field
     */
    public function __construct(private readonly array $problems)
    {
        parent::__construct(substr('invalid invoice: ' . implode(', ', array_keys($problems)), 0, 200));
    }

    /**
     * Creates an error with one problem.
     */
    public static function single(string $path, string $message): self
    {
        return new self([$path => $message]);
    }

    /**
     * Runs a check and returns the problems it raised, optionally prefixed with a path.
     *
     * @param \Closure(): mixed $check
     *
     * @return array<string, string>
     */
    public static function capture(\Closure $check, string $prefix = ''): array
    {
        try {
            $check();
        } catch (InvalidInvoice $e) {
            return '' === $prefix ? $e->problems : $e->prefixed($prefix)->problems;
        }

        return [];
    }

    /**
     * Returns the stable machine-readable code.
     */
    public function errorCode(): string
    {
        return self::CODE;
    }

    /**
     * Returns the problems keyed by path.
     *
     * @return array<string, string>
     */
    public function problems(): array
    {
        return $this->problems;
    }

    /**
     * Returns the paths of all the problems.
     *
     * @return list<string>
     */
    public function paths(): array
    {
        return array_keys($this->problems);
    }

    /**
     * Returns a copy whose paths start with the given prefix.
     */
    public function prefixed(string $prefix): self
    {
        $out = [];
        foreach ($this->problems as $path => $message) {
            $out[$prefix . '.' . $path] = $message;
        }

        return new self($out);
    }
}
