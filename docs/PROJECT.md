# Project record

## Objective

Builds UBL 2.1 invoices in XML from typed PHP objects, with decimal totals, tax summaries and checks before writing the document.

## Scope

- In scope: the public API described in [README.md](../README.md): `Builder`, `Invoice`, `Party`, `Line`, `Tax`, `AllowanceCharge`, `Totals` and `InvalidInvoice`; the UBL 2.1 Invoice XML output; the tests in `tests/`.
- Out of scope: digital signatures, sending invoices to a tax authority, country tax profiles, credit notes, PDF output, and anything that needs third-party dependencies or I/O without an accepted decision record.

## Timeline

| Date | Event                                                 |
| ---- | ----------------------------------------------------- |
| 2026 | Repository created from the factory utility template. |

## Effort metrics

Values below are filled in by the factory when they are measured.

| Metric                  | Value               |
| ----------------------- | ------------------- |
| Tokens (input / output) | 273954 / 98346      |
| Hours (human)           | pending measurement |
| Cost (USD)              | 0.5916              |
