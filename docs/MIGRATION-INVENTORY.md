# Read-only WordPress migration preflight

An existing WordPress administrator can open Tools → Bookwell (`tools.php?page=bookwell-migration-inventory`). Core `manage_options` protects the menu and the renderer checks the capability again. This is not a public REST endpoint and does not authenticate SaaS staff as WordPress administrators.

The report contains only numeric counts for the seven controlled clinic tables, sample clinics, empty identities, orphaned memberships/appointments, clinics without an owner and invalid appointment intervals. It never selects names, emails, phones, Firebase UIDs, invitation tokens or signaling payloads. Missing tables, unsupported source schemas and failed counts fail closed instead of becoming zero. The fixture booking tables and Contact Aladdin enquiries are excluded.

These are live aggregate reads, not a consistent snapshot, export, migration or acceptance of account activation. `migration_accepted` is always false. No database mutation, cleanup, freeze, schema update or account activation is performed by this page. Retain the report privately and use it to scope a separately verified consistent export/import, identity/membership mappings, sample classification, reconciliation and rollback. Do not infer there are no real records from old demo descriptions.

The administrator's WordPress locale controls explanatory gettext strings; canonical JSON keys and numbers remain machine-readable. Literal bookwell-clinic text domain, init loading, POT and Arabic PO/MO are included.
