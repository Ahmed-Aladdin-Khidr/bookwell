# Free installable web app

The website installs as a standalone web app on supported Android browsers; iPhone/iPad users use Safari → Share → Add to Home Screen. This is the free iOS distribution route, not an App Store/TestFlight/native IPA release. Native iOS development/simulator builds remain in the separate app repository.

Activate `bookwell-pwa` for the accepted platform release. Both public pages and the isolated clinic shell include the manifest and installation script. The bilingual manifests point directly to the EN/AR private app and use the established Bookwell icon/theme. The service worker has no Cache API or database: private navigation remains network-only, and no account, appointment, API or media response is persisted. Offline private navigation shows a generic reconnect page. Other navigation, API requests, mutations, admin and foreign origins are untouched.

Validation: three service-worker policy tests, private-shell integration, both manifests, active controlling worker, empty cache storage and offline navigation under an injected network failure in the isolated QA service worker. Browser acceptance uses the career repo's reusable tools/hosting/check-bookwell-pwa.mjs through the existing Chrome queue. Physical iPhone Add to Home Screen remains a device check, not proven by desktop Chrome.
