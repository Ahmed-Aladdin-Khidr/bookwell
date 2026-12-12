# Bookwell — personal WordPress project

Clean-room personal source only. Never add company/client data, secrets or private repositories. Main stays protected; use a branch/PR, required CI, then the saved release tooling. Publication requires the current user's authorization.

Ahmed reports 60%+ mobile traffic (11 Dec 2026). Mobile is the primary layout: verify actual small-screen overflow, 44px touch controls, keyboard/forms, contact-panel placement and reduced motion. Every new or touched WordPress release must retain independent MOBILE AND DESKTOP performance gates. Do not treat a mobile-only check as desktop coverage or a lab score as measured public US visitor performance.

Reuse maintained owned plugins/shared Aladdin UI via pinned commits and verify integration; do not regenerate per-site scripts or copy a component into a divergent fork. Deployment and host repair use tools/build-hosted.py, tools/deploy.py and docs/HOSTING.md. Keep core/config/database and unrelated hosts outside code releases; the managed root rewrite/cache policy is explicitly scoped and backed up.

The retired fictional booking fixture contains only synthetic contact values, sends no booking email and expires after24h on subsequent traffic. Real SaaS account/clinic/appointment records are durable until an authorized deletion; never apply fixture expiry to them. Real project enquiries go separately to the existing Contact Aladdin/Brevo service, retained so Ahmed can reply. Optional booking-to-project contact requires a visible unchecked opt-in. Never collect addresses while typing or send emails/names/messages/phones/notes to analytics. demo_booking_completed and genuine generate_lead remain distinct; respect opt-out.

Shared contact controls are nonmodal and must not cover other forms. Keep existing form success independent from contact-delivery success. SEO/structured data describes the actually released software and its real author; do not promote fictional clinic reviews or locations to real-business schema.

Record measured before/after evidence for security/performance stories. A blocked external crawler/browser check is blocked, not passed; never bypass human challenges or weaken zone-wide security shared with other sites. New posts stay drafts until Ahmed approves.

Every Bookwell SaaS feature must have a separate PR with focused tests, declared dependencies and verification evidence (Ahmed, 11 Dec 2026). Launch post stays held until all promised free web/Android/iOS routes and features are released and verified. All releases remain mobile-first and theme-consistent.

This repository deploys WordPress marketing/PHP/MySQL on InfinityFree. The independent React, Flutter and JavaScript API live in their own repositories; the API uses its own Workers/D1 deployment. Do not re-enable the retired Bookwell Pages Git project, its preview deployments, Playground package jobs or browser-WASM WordPress bootstrapping. Cloudflare DNS/proxy remains in use. tools/build-hosted.py and the hosted GitHub Actions checks/deploy are authoritative. Historical site/ assets are not a deployment target.

Every public page needs server-rendered OG title/description/image and fresh unauthenticated crawler verification, plus actual LinkedIn Post Inspector acceptance when changed. A browser DOM check alone does not prove crawler access. The current preview fix is the narrow header policy in infrastructure/cloudflare/social-preview.json: no Worker/new host, no app/API/admin/login routes or backend subdomains. Keep its public allowlist current and preserve original client identity. Never infer indexing from a successful live availability test.


WordPress localization (Ahmed, 12 Dec 2026): use standard WordPress gettext APIs with literal text domains, extractable POT catalogs, translated PO/MO files and wp.i18n/JSON for JavaScript UI. Load translations at the documented lifecycle; use WordPress locale/RTL/date/number/plural APIs. Keep editable translated page content separate from code strings. Verify English fallback, Arabic/RTL, administrator locale and scoped switch_to_locale()/restore_previous_locale() behavior. Do not add custom English/Arabic string switches or replace core language attributes.
