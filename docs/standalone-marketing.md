# Separate WordPress marketing artifact

Run `python3 tools/build-marketing.py` after initializing the pinned shared UI/security submodules. CI publishes `standalone-marketing-preparation`, separate from the existing studio release and its deployment job. No deployment consumes this new artifact.

The package contains only the Bookwell theme, marketing/download plugins, owned Contact Aladdin service, security toolkit and core WordPress locale adapter. It omits the clinic API, legacy booking plugin, fictional demo bootstrap/content/tracking, native/PWA wrapper and usage collector. Its file manifest records hashes; `site-scope.json` identifies bookwell.aladdinpop.com and explicitly marks runtime acceptance/deployment false. WordPress core/config/database/credentials are not packaged.

This is packaging preparation, not an installable accepted launch. The content installer no longer requires the legacy clinic class. Both administrator and CLI entry points require the separate HTTPS marketing host or explicitly marked loopback QA9430; capability/nonce, migration-lock and backup protections remain. Hosted CI deactivates the clinic plugin, verifies its class absent and reruns initial marketing/editorial-preservation checks. Initial database/privacy copy and app links are handled in the separate navigation/content PR; final standalone English/Arabic/administrator/scoped locale acceptance remains required. Hosting identity, isolated document root, backups, actual contact delivery/storage, SEO/preview crawling and mobile/desktop checks are required before enabling the new destination. The current studio deployment is unchanged. Never install this package on booking.aladdinpop.com or claim the studio has been restored.


# Isolated marketing deployment

The production environment's BOOKWELL_MARKETING_DEPLOY_ENABLED repository variable must remain absent/false until fresh WordPress installation and backup are verified on bookwell.aladdinpop.com. Once enabled, a main push deploys only the separately built marketing artifact after all build, hosted, security and mobile/desktop performance gates pass. The existing encrypted FTP secrets are reused; no credentials are copied to source.

The deployment policy requires the exact marketing scope document and allowlists only marketing/download/contact/security plugins, Bookwell theme, locale MU file and managed WordPress rewrites. Private clinic, studio demo and other runtime files are rejected before connecting to FTP. A standalone artifact cannot target the old studio. The existing stage/hash/readback/backup/automatic rollback process is shared. Marketing never reads or changes the studio W3TC policy.

Deployment uploads code only. Activate reviewed plugins/theme and run guarded marketing setup separately, verify localized editable pages, contact preflight/delivery, HTTPS, SEO/previews and mobile/desktop performance before announcing. Receipt and rollback artifacts are scoped to the marketing job. Deferred feature flags and public APK release remain independent.
