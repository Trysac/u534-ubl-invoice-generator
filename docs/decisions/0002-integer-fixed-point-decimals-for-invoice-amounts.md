# Integer fixed-point decimals for invoice amounts

Status: accepted (generated, pending human review)

## Context

Invoice totals must be exact and rounded half up at 2 decimals, per line and per tax category. Floats cannot represent amounts such as 0.335, and bcmath is an optional extension that may be missing.

## Decision

Amounts are parsed from strings or integers of minor units into integers scaled by 10000, and multiplied and rounded with integer arithmetic with overflow detection. Floats are rejected by the parameter types under strict types. Each line is rounded first, tax is computed per category and rate on the sum of the rounded lines, and the document tax is the sum of the rounded subtotals.

## Consequences

Results are exact and deterministic with no extension beyond dom. Values are limited to 7 integer digits and 4 decimals, and larger values are rejected with InvalidInvoice. Other rounding rules, such as rounding per document, need a different profile.
