# Testing

## Running

```sh
composer install
php vendor/bin/phpunit                      # all tests except the conformance group
php vendor/bin/phpunit --group conformance  # schema validation against UBL-Invoice-2.1.xsd
```

The conformance group reads the schema from `UBL_DIR` if that environment variable is set, otherwise from `build/ubl-2.1`. Without the schema file the tests are skipped with a message.

## Test files

Tests live in `tests/` in the namespace `Trysac\UblInvoiceGenerator\Tests`.

- `tests/InvoiceTest.php`: tests of the public API. It covers the totals of a one-line invoice, the root element and namespace, `TypeError` for float amounts, integer minor units and whole quantities, half-up rounding per line, tax subtotal ordering by category and rate, document allowances and charges, line allowances and charges, the three currencies `PEN`, `EUR` and `USD`, rejection of unknown currencies, collection of all problems, invalid dates, party, line and tax field checks, the allowance and amount limits, the Builder line and charge limits, and the escaping of text. It also checks that the three fixture files exist.
- `tests/ConformanceTest.php`: marked with `#[Group('conformance')]`. For each fixture it generates the XML and validates it with `DOMDocument::schemaValidate()` against the UBL 2.1 Invoice schema. It is skipped when the schema file is absent.
- `tests/InvoiceFixtures.php`: builds the invoices used by the tests and the fixtures: `simple`, `two-taxes` and `allowance`, with invented parties.
- `tests/TextTest.php`, `tests/TextPropertiesTest.php`: tests of the text validation in `Text`, with fixed cases and generated cases.
- `tests/TotalsPropertiesTest.php`: generated-input tests of the totals computed by `Totals`.

## Fixtures

`tests/fixtures/ubl/simple.xml`, `two-taxes.xml` and `allowance.xml` are UBL 2.1 example documents for the three fixture invoices. `InvoiceTest` checks that they exist. The reviewed test code does not compare them byte for byte with the generated output.

## Policy

- Tests exercise the public API and assert returned values and thrown exceptions with their paths.
- Tests use no network and no wall clock; the issue date is passed explicitly.
- Conformance tests are isolated in the `conformance` group so that the default run does not need the schema.
