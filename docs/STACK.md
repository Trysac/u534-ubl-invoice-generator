# Stack

## Used

| Tool | Why |
|---|---|
| PHP 8.4 or newer | Runtime; every file declares `strict_types=1`. |
| `dom` extension | `DOMDocument` writes the UBL XML with escaped text. |
| Composer | Package metadata and PSR-4 autoloading of `Trysac\UblInvoiceGenerator`. |
| PHPUnit | Tests, using the attributes `#[DataProvider]` and `#[Group]`. |

The library has no runtime dependencies beyond the standard library and the `dom` extension.

## Discarded

No discarded tools are recorded in this repository.
