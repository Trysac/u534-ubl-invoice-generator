# ubl-invoice-generator

Builds UBL 2.1 invoices in XML from typed PHP objects, with decimal totals, tax summaries and checks before writing the document.

Writing a UBL invoice by hand means knowing the order of dozens of elements and adding up taxes without rounding errors. This library takes a typed invoice, computes the totals with exact integer decimals and writes XML in the element order the UBL 2.1 Invoice schema requires.

## Install

The package is not published on Packagist. Install it from the repository:

```
composer config repositories.ubl vcs https://github.com/Trysac/u534-ubl-invoice-generator
composer require trysac/u534-ubl-invoice-generator:dev-main
```

It needs PHP 8.4 or newer and the `dom` extension. It has no runtime dependencies beyond the standard library.

## Usage

```php
<?php
use Trysac\UblInvoiceGenerator\{Builder, Line, Party, Tax};

$invoice = (new Builder())->id('INV-001')->issueDate('2026-01-15')->currency('PEN')
    ->supplier(new Party('Acme Andina SAC'))->customer(new Party('Cliente Demo SA'))
    ->addLine(new Line('Widget', '2', '50.00', new Tax(18)))->build();
echo $invoice->toXml();
```

All parties in the examples are invented. `Builder::build()` reports every problem at once in an `InvalidInvoice`; `paths()` lists them, for example `lines` and `supplier.name`. The issue date is an argument and the clock is never read, so the same invoice always produces the same bytes.

## Public API

- `Builder`: `id(string)`, `issueDate(string)` (YYYY-MM-DD), `currency(string)`, `supplier(Party)`, `customer(Party)`, `addLine(Line)`, `addAllowanceCharge(AllowanceCharge)`, `build(): Invoice`.
- `Party(string $name, ?string $id, ?string $street, ?string $city, ?string $country)`; the country is two capital letters (ISO 3166-1 alpha-2).
- `Line(string $description, string|int $quantity, string|int $price, Tax $tax, list<AllowanceCharge> $allowanceCharges = [], string $unitCode = 'C62')`.
- `Tax(string|int $rate, string $category = 'S')`; the rate is a percentage from 0 to 100 with at most 2 decimals, the category is one or two capital letters (UNCL5305 code). Tax rules of a country need their own profile.
- `AllowanceCharge::allowance(string|int $amount, string $reason, ?Tax $tax = null)` and `AllowanceCharge::charge(...)` with the same arguments. A document-level allowance or charge requires a tax.
- `Invoice`: read-only properties `id`, `issueDate`, `currency`, `supplier`, `customer`, `lines`, `allowanceCharges`; `totals(): Totals`; `toXml(): string`.
- `Totals`: read-only integer properties in minor units (hundredths): `lineExtension`, `allowanceTotal`, `chargeTotal`, `taxExclusive`, `taxTotal`, `taxInclusive`, `payable`, plus `lineDetails` and `subtotals`.
- `InvalidInvoice` extends `InvalidArgumentException`. It carries every problem keyed by path: `problems(): array<string, string>`, `paths(): list<string>`, and `errorCode()`, which returns `invalid_invoice`. `Builder::addLine()` and `Builder::addAllowanceCharge()` throw it with the path `lines` or `allowanceCharges` when the maximum is reached.
- A `float` amount, quantity, price or rate throws `TypeError` under `declare(strict_types=1)`. Use a decimal string or an integer.

## Amounts, rounding and totals

- Amounts are decimal strings or integers of minor units (`5000` is `50.00`). Quantities and rates given as integers are whole numbers.
- Each line is rounded half up to 2 decimals: three lines of `0.335` give three `0.34` lines and a total of `1.02`.
- Line allowances and charges change the line amount. Document allowances and charges change the taxable amount of their category and rate; `LineExtensionAmount` stays the sum of the lines.
- Tax is computed per category and rate on the sum of the rounded lines, then rounded half up. `TaxSubtotal` elements are ordered by category and then rate, and they sum to the document `TaxAmount`.
- Example: one line of `100.00`, a document allowance of `10.00` and tax `18` give a taxable amount of `90.00`, tax `16.20` and `PayableAmount` `106.20`.

## Limits

- At most 1000 lines per invoice, 100 document allowances and charges, and 100 allowances and charges per line.
- Text fields (`description`, `name`, `street`, `city`, `reason`) are at most 200 bytes; `id` is at most 50 bytes. Text must be non-blank, valid UTF-8 and free of characters that XML 1.0 forbids.
- Quantity is greater than zero, with at most 4 decimals and at most 7 integer digits; a whole integer quantity is at most 9999999.
- Price is non-negative with at most 4 decimals and at most 7 integer digits; an integer price is minor units, at most 999999999.
- Allowance and charge amounts have at most 2 decimals; an integer amount is minor units, at most 999999999.
- A line net amount is at most 1000000000000000 minor units. An allowance may not exceed the amount it reduces.
- The currency is checked as three capital letters; it is not checked against the full ISO 4217 list.
- Every `currencyID` in the output is the invoice currency.

## Scope

Not provided: digital signatures, sending the invoice to a tax authority, country-specific tax profiles, credit notes and PDF output. Any country's tax rules need their own profile.

## Security

See [docs/SECURITY.md](docs/SECURITY.md) for the threat model, what the library defends against and its limits.

## How to verify

```
composer install
php vendor/bin/phpunit
```

Conformance tests validate the generated invoices against the official `UBL-Invoice-2.1.xsd`. They run only with `php vendor/bin/phpunit --group conformance`, and they read the schema from `UBL_DIR` (environment variable) or from `build/ubl-2.1` by default. They are skipped with a message when the schema file is absent.

## License

MIT
