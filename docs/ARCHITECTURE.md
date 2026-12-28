# Architecture

The library turns typed PHP objects into a UBL 2.1 `Invoice` XML document. All classes are in the namespace `Trysac\UblInvoiceGenerator`.

- `Builder` collects the parts and validates all of them in `build()`. It returns an `Invoice` or throws one `InvalidInvoice` that lists every problem by path.
- `Party`, `Line`, `Tax` and `AllowanceCharge` are immutable value objects. Each validates itself and reports paths relative to itself; `Builder` prefixes them, for example `lines[0].tax.rate`.
- `Decimal` parses and rounds with integers only. Values are held at four decimals (10000 units per 1.0). `Decimal::mulDiv` performs half-up multiplication and division and returns null on overflow. No floats are used.
- `Totals` computes each line amount rounded half up to 2 decimals, groups the taxable amounts by category and rate, computes the tax of each group, and derives the document totals in minor units.
- `Invoice` holds the validated values. `toXml()` calls `Totals` and then `UblWriter`.
- `UblWriter` is internal. It writes the elements in UBL 2.1 schema order with `DOMDocument`, which escapes text content and attribute values.
- `Text` rejects blank text, invalid UTF-8, characters XML 1.0 forbids, and text longer than the given byte limit.
- `InvalidInvoice` extends `InvalidArgumentException` and stores problems as a path-to-message map.

The issue date is an input; the clock is never read, so the output is deterministic for the same invoice.
