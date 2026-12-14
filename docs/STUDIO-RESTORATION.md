# Original studio restoration

The original booking.aladdinpop.com remains the fictional Bright Smile Studio; Bookwell marketing belongs on bookwell.aladdinpop.com. Do not run the platform installer on the studio.

`wp eval-file tools/restore-studio.php` is a read-only preview. Mutation additionally requires BOOKWELL_RESTORE_STUDIO=true in the explicitly authorized execution context. The script requires the exact studio host (or an explicit local demo), original theme/front/settings and both original privacy/contact backups. It does not reseed bookings or modify user/clinic tables.

Before applying: preserve the private final legacy archive, external presentation backup and rollback evidence. Review every preview ID. The tool keeps a durable full presentation snapshot and a lock on any failure. Do not remove a failure lock or rerun an uncertain action before inspecting state. Repeated successful runs preserve the first snapshot.

The recovery snapshot contains options, theme and full affected page content/meta. Recovery must restore only these scoped presentation entries, preserve the snapshot, and verify unrelated records. Full synthetic round-trip coverage lives in tools/check-studio-restoration.php and refuses every database except the disposable bookwell_studio_restore_qa fixture.

Local 14 Dec acceptance: real WordPress preview unchanged; original theme/front/privacy/contact restored; managed marketing pages drafted; repeat idempotent; snapshot recovery restored the pre-change presentation; user rows identical. Missing original backups fail closed. Production execution has NOT happened. InfinityFree has no SSH: the plugin adds Tools → Restore original studio only on the exact studio host. Both preview and apply use separate WordPress nonces and manage_options checks, then load the same guarded operation as WP-CLI. Actual WordPress action tests in tools/check-studio-admin.php verify anonymous/invalid nonce/cross-mode nonce rejection, read-only preview and authorized apply in the disposable fixture. HTTP browser acceptance on the installed host remains part of production execution. Never upload a temporary public installer or web shell.
