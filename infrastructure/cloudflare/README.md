# Public social preview compatibility

The deployed request-header rule normalizes origin-facing User-Agent only for known preview/search crawlers, on exact `booking.aladdinpop.com` public marketing paths and public WordPress robots/sitemaps. The actual client value is preserved in `X-Bookwell-Original-User-Agent`. Cloudflare's original client analytics are retained.

This uses no Worker, new host, DNS change or zone-wide security downgrade. App routes (`/app`, `/ar/app` and descendants), API/admin/login routes, REST/preview queries, authenticated WordPress cookies and every other subdomain—including the independent API at api.booking.aladdinpop.com—are excluded. Same actual public HTML is served; this is not an alternative bot-specific marketing page.

`social-preview.json` records the reviewed rule and its scope. `python3 tools/check-social-preview-policy.py` runs in CI and rejects private-path/other-host inclusion, expression drift and lost original-client preservation. New public pages need explicit allowlist updates and fresh crawler/actual-platform acceptance before release. These checks do not automatically mutate Cloudflare.

Applied12December2026 to zonealaddinpop.com, ruleset`a9d01d9d93d24d6fb8c8bdd0dcf04d47`, rule`a47318b3d0f14009b9b109484a647b54`, ref`bookwell_public_social_preview_v1`, version2. The authenticated browser API template and private before/after receipts are maintained in the personal operations repository. Update only this rule with a version guard and read-back. Rollback: disable only this rule; do not disable shared security settings or change unrelated hosts.

Verified live: actual LinkedIn Post Inspector ingested title/description/image, eight known-platform HTTP probes returned OG metadata, all seven EN/AR public pages and a slashless link passed, sitemap returned XML, and app routes retained their previous origin behavior. Google live URL test reported available/indexable after the rule; indexing itself is asynchronous. Platform caches may retain older previews until re-inspection or expiry.

Search Console subsequently processed the public sitemap successfully and discovered11pages. One homepage indexing request was accepted into Google’s priority crawl queue; that is not evidence of completed indexing.
