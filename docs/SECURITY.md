# Security notes

## Threat model

`trysac/u534-ubl-invoice-generator` is a pure library without I/O: it builds strings in memory and returns them. It reads no files, opens no network connections and uses no environment variables except the test-only `UBL_DIR`.

Defended:

- **Invalid or hostile input**: every part is validated in `Builder::build()` and every problem is reported with its path in `InvalidInvoice`. Text must be non-blank, valid UTF-8 and free of characters that XML 1.0 forbids.
- **Injection into the XML**: text and attribute values are written through `DOMDocument`, which escapes them. Element names are fixed in the code.
- **Numeric errors**: amounts are integers, never floats; a float argument throws `TypeError` under strict types. Multiplications and additions are checked for integer overflow and rejected when they overflow.
- **Resource abuse**: the number of lines and allowances and charges is capped, and text and numeric fields have explicit length and size limits (see README).
- **Unsafe deserialization**: the library never calls `unserialize()` and never evaluates code or builds shell commands.

Not defended or outside the library's control:

- **Legal and tax correctness**: the library checks format and arithmetic, not whether a tax rate, category or allowance is correct under any country's rules. Country tax profiles are not implemented.
- **Schema conformance beyond the checks**: the element order follows UBL 2.1, but the generated XML is only validated against the official XSD by the conformance tests, which are skipped when the schema files are absent.
- **Currency and dates**: the currency is checked as three capital letters, not against the ISO 4217 list. The issue date is checked as a real calendar date but is not checked for plausibility.
- **Authenticity and integrity**: there are no digital signatures, so the library cannot prove who issued an invoice or that it was not altered after writing.
- **Transport and storage**: the library does not send, store or encrypt the XML; these are the caller's responsibility.
- **Dependencies**: the library has no runtime dependencies; the security of the PHP runtime and its `dom` extension is not covered here.

## Publishing

The package is not published to Packagist. Installation is from the repository. Registry publishing is prepared but has not been uploaded. Releases are git tags.
