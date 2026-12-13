# Private profile migration snapshot

The administrator Tools → Migration inventory page offers an explicit nonce-protected POST download. `manage_options` is required. The JSON attachment contains personal profile data: keep it outside public repositories and analytics. The server does not create an export file. Responses use private/no-store headers, JSON content type, nosniff and noindex.

This export supports source schema 3 only, at most 500 profiles, and **no clinical rows**. All seven tables must exist, pass inventory integrity checks and use InnoDB. If any clinic, membership, booking, event, signal or invitation exists, the export fails rather than silently dropping it. Unknown schemas, failed reads, count mismatches and transaction failures also fail closed.

The source reads run in one explicit REPEATABLE READ, READ ONLY consistent transaction, always closed with ROLLBACK. See [MySQL transaction syntax](https://dev.mysql.com/doc/refman/8.4/en/commit.html). The payload retains the source profile ID, Firebase UID, email, name, phone, language and creation timestamp. Importers must validate format, exact source site, schema, identity uniqueness and the destination model; never merge accounts by email alone.

A downloaded snapshot is preliminary evidence only: `writes_frozen` and `migration_accepted` remain false. It does not disable old writers, import destination records, enable the account API or approve cutover. Final migration still requires a scoped write freeze, fresh consistent snapshot, identity-preserving import, count/field reconciliation, rollback evidence and deliberate activation. Keep the WordPress marketing/contact/analytics routes working independently.

Verification: five focused tests cover profile preservation, rejection of clinical rows, unsupported storage engines, incomplete reads, profile bound, failed transaction start and failed rollback. The full PHP suite and WordPress coding standards must also pass. No real profile fixtures belong in tests.
