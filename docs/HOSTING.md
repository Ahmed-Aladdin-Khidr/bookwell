# Hosted Bookwell operations

Production URL: https://booking.aladdinpop.com, WordPress on InfinityFree. WordPress and its administrator account are installed separately; Git controls the custom plugin/theme and hosted-demo bootstrap.

## Repeatable release

1. Branch → PR → PHP matrix, WPCS, unit tests, real WordPress/MySQL browser tests and three-run mobile Lighthouse budgets.
2. Merge only after all checks pass. The main workflow deploys its tested artifact automatically using the production environment and encrypted FTP_SERVER, FTP_USERNAME, FTP_PASSWORD repository secrets.
3. `python3 tools/build-hosted.py` produces dist/wp-content and a SHA-256 manifest. `tools/deploy.py` refuses other document roots/accounts, verifies every local file and backs up the affected remote files. It stages dependencies before publishing the MU loader last, rechecks remote hashes before replacements, and restores affected files if the upload fails. No database, wp-config, WordPress core or unrelated files are deployed or deleted. The only root configuration change is the managed WordPress rewrite block in .htaccess: other host directives are preserved, the original file is backed up, and the merged file is hash-verified.
4. First hosted request activates Bookwell, switches to Bright Smile and seeds fictional content by stable slugs. An atomic option lock prevents competing seeds. The successful seed option prevents repeat content changes on later releases. Failed seeds release the lock; after a hard process crash, inspect content and remove only the stale bookwell_demo_seed_lock option before retrying.
5. After deployment, verify the bookwell-release meta value matches the main workflow commit, page/REST functionality, no Playground iframe, SSL and analytics opt-out. Live regional timing is distinct from controlled CI budgets.

Do not use deployment as a WordPress-core upgrade or database restore. Back up the database separately through the personal host before schema/content changes. The seed runs once and must not overwrite later edits. Future content/schema migrations need explicit versions and rollback planning.

## Hosted demo privacy and behavior

The site is a fictional business. No real emails are sent. Before a booking reaches storage, name/email become Demo visitor/demo@example.com and phone/notes become empty. The form asks users to use fictional details. Bookings older than 24 hours are removed on a subsequent visit, with the cleanup checked at most hourly. Guest admin access and registration are disabled. Admin authentication remains private.

Availability and booking REST responses use no-store. The nonce-bearing booking page and logged-in pages must not be placed behind full-page caching. Browser time marks and opt-out follow the existing exact-host analytics bootstrap. The source of that shared bootstrap remains the personal analytics tooling; refresh it there before rebuilding.

## Rollback

Upload failures restore affected code files immediately. For a failed release after activation, deploy a known-good Git revision with the same build/deploy commands. Download the deployment-backup artifact when necessary to restore exact previous code files. A code rollback does not reverse database migrations or new bookings. For an empty/missing WordPress rewrite block, the same deploy.py supports --rewrites-only with a built release and the normal credentials/backup arguments; do not hand-edit unrelated host directives.

For the initial hosting cutover, preserve the old Cloudflare Pages target and change only booking's DNS record after origin SSL is installed and checks pass. Restore that exact saved record to return traffic to the previous demo. Never change parent nameservers, zone-wide SSL settings or other hosts. SSL issuance uses only _acme-challenge.booking.aladdinpop.com. Certificate renewal is a separate host maintenance obligation; the DNS challenge can be reused, but do not assume a Git code deployment renews it.

Reusable personal control-panel, SSL and DNS commands are documented in the career repo tools/hosting/README.md. Keep account-specific configuration and receipts private. Stop at a login, human challenge or unexpected domain/root; do not bypass it.

## Live checks

Dispatch Live site checks after initial DNS cutover. Subsequent successful main CI/deploy runs trigger it when BOOKWELL_HOSTED_LIVE is true. It runs the same browser and Lighthouse budgets against public HTTPS and saves runner country/Cloudflare trace with the reports. A US runner trace evidences a US test, not every real visitor. Failed live checks require investigation and do not reverse database changes automatically.

The raw HTTP HEAD probe is diagnostic, not a browser-health gate: this zone may return a managed challenge to command-line clients. Its actual headers remain in the artifact. Standard browser tests must still load and validate the real WordPress pages; never skip their status/content/booking assertions or bypass a human check.

## Cache policy

The host installer enabled W3 Total Cache static HTML caching; a clean homepage response advertised a 30-day lifetime and booking/REST paths were absent from its exclusions. The release keeps compression and static-asset browser caching, disables that static HTML page cache, and adds dynamic-path exclusions in the existing protected W3TC config if present. Only those selected nonsecret settings are kept in CI receipts; raw cache config is never uploaded as an artifact. The root-rule merge removes only the W3TC page-cache block and preserves browser-cache/other directives. This prevents cached booking nonces/dates and stale releases from bypassing PHP. Real public performance remains measured against the existing budgets.

## Shared capabilities and real enquiries

Speed & Security Toolkit and aladdin-ui are pinned as Git submodules. The release includes the actual toolkit and shared UI assets with their source/license, avoiding a per-site fork and avoiding a new runtime CDN dependency. Keep submodule updates in reviewed PRs and run the full booking/contact/layout/performance suite. The toolkit’s Bloom-only tracking include does not run on Bookwell.

Aladdin Site Tools adapts the shared nonmodal contact dock to WordPress. Mobile and booking/contact pages use normal flow; the panel never blocks the demo form. Real submissions go to the existing contact.aladdinpop.com Worker with its existing Brevo secret. They are stored in that Worker’s LEADS KV without an expiry, with source/page/UTM and owner notification. No key is copied to the browser or WordPress. The optional booking checkbox creates a separate real project enquiry only when selected. An unconfirmed enquiry does not count as a saved lead and does not undo a confirmed demo booking.

Analytics events: demo_booking_completed means a successful fictional booking (demo=true, service_id, source only). generate_lead means a confirmed real project enquiry. Names, emails, phones, message text and booking notes are excluded from those events. Opt-out suppresses analytics even when a booking or enquiry succeeds.

Every PR and main release now runs three mobile and three desktop Lighthouse runs on both Home and Book, saving separate report folders. This is a standing mobile-first requirement because Ahmed reports 60%+ mobile traffic; desktop performance is independently checked. Real public regional audits remain separate and must not be claimed passed when Cloudflare challenges the test browser.

CI uses the documented MySQL 8 service already included in the Ubuntu 24.04 runner, with an isolated bookwell database/user. This keeps real SQL/concurrency coverage without depending on Docker Hub availability during each run. Generated shared-asset folders are explicitly created, so a clean Git checkout does not rely on untracked empty local directories.

InfinityFree upload lesson (11 Dec 2026): a PNG sent with an image extension was recompressed by the host, causing the staged checksum gate to stop before publication. The saved bounded FTP probe proved that a neutral `.tmp` upload followed by rename preserves the original bytes. The deployer uses that sequence for payloads and still verifies both staged and final SHA-256; mismatches identify the file and byte counts without printing contents. The failed release remained rolled back and was not reported as deployed.

## Firebase identity foundation
The clinic extension uses a pinned `firebase/php-jwt` verifier (BSD-3-Clause) to validate Google's RS256 signature and Firebase project issuer/audience, token times, UID and verified Google email. The verified identity deliberately contains no clinic role. Clinic membership/permissions are a separate server-side concern. This foundation is packaged but does not activate a clinic app or change public bookings. Do not describe it as completed Google signup until the client/provider integration is released and verified. Each subsequent SaaS feature has its own PR.

WordPress localization follows [I18N.md](I18N.md). Before publishing the locale migration, verify the official Arabic core language pack is installed without changing the site's configured default language. Release artifacts include the early public-page locale MU plugin and bundled plugin catalogs. English uses WordPress's standard `en-US` HTML language attribute; Arabic uses core RTL. Do not restore the former custom language-attributes filter to satisfy an obsolete test.
