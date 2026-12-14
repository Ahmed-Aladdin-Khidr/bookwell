# Historical implementation snapshot — superseded14December2026

This is the pre-launch README preserved for technical history. Its prototype, disabled-production, pending-feature and old-domain statements are historical, not current setup or release status. Use the repository root README and current source/configuration.

# Bookwell clinic platform

Bookwell coordinates clinic appointments in English and Arabic. This repository owns editable WordPress marketing, public downloads and the transitional PHP/MySQL application. The new dedicated Bookwell theme replaces the BrightSmile dental prototype; clinic marketing is specialty-neutral.

**Architecture transition in progress:** React web, native Flutter screens and a separate JavaScript API are being implemented in independent repositories. The currently published hybrid APK is a prototype; these foundations are not a completed native release.

**[Open Bookwell](https://booking.aladdinpop.com/)** · **[Clinic app](https://booking.aladdinpop.com/app/)** · **[Get the app](https://booking.aladdinpop.com/downloads/)** · **[Flutter source](https://github.com/Ahmed-Aladdin-Khidr/bookwell-app)**

## Separate platform repositories

- [Web application](https://github.com/Ahmed-Aladdin-Khidr/bookwell-web): React/PWA implementation.
- [Mobile application](https://github.com/Ahmed-Aladdin-Khidr/bookwell-app): Flutter Android/iOS implementation.
- [Backend](https://github.com/Ahmed-Aladdin-Khidr/bookwell-api): Node-compatible API with a Workers deployment adapter.
- [Shared contract](https://github.com/Ahmed-Aladdin-Khidr/bookwell-sdk): OpenAPI, generated TypeScript/Dart clients and validators.

The planned public directory lists only clinics that explicitly publish a listing; private patients and staff records are excluded. Analytics acceptance and skippable EN/AR tutorials are release gates for each new client.

## Existing transitional clinic workflows

- Google or verified email/password accounts, profile settings and password recovery through Firebase Authentication.
- Clinic owners create and configure workspaces, invite verified staff by email, and manage access. Dentist, receptionist and patient permissions are checked on the server.
- Patients book a time and see their own appointments plus anonymous queue tickets. Reception confirms arrival and updates queue status; dentists access their assigned consultations.
- Concurrent bookings use transactional checks, request identifiers and version guards. Visible clinic pages poll for changes and show in-app notifications.
- Scheduled and on-demand video requests use WebRTC, with dentist admission and access revoked when the consultation ends. No recording or TURN relay is included; connectivity depends on the network.
- Account deletion prepares a safe handoff to Firebase, preserves data if fresh sign-in is required, and prevents a deleted identity's old token from recreating its WordPress account.

Real clinic records are durable until an authorized deletion. This is appointment coordination, not a medical-records system or emergency service. Background push notifications and a compliance certification are not included in this release.

## Website and apps

WordPress provides editable EN/AR marketing pages, RTL layouts, structured SoftwareApplication data, social previews and the branded favicon. The private application uses no-store responses and excludes marketing recording scripts. The network-only PWA worker offers a generic offline page without caching patient records.

The website/installable web app is the universal free route, including iPhone and iPad. The download page shows the latest verified signed Android APK when published, retaining the last good release if metadata refresh fails. Android installation availability depends on device and regional requirements. Native Flutter iOS builds are tested development artifacts; there is no public App Store, TestFlight or IPA release.

## Deployment and data

| Component | Provider and responsibility |
| --- | --- |
| WordPress and clinic API | InfinityFree PHP hosting at `booking.aladdinpop.com` |
| Durable clinic records | Hosting MySQL database; tenant-scoped REST access |
| Authentication | Firebase Spark: Google and email/password; no Firestore, Storage, Firebase Analytics or billing dependency |
| Mobile client | Separate Flutter repository with Android and iOS CI |
| Public downloads | Verified GitHub Release assets, read by WordPress without blocking page rendering |
| Domain | Cloudflare DNS/proxy; old Pages/Playground deployments and PR comments disabled |

The shared Aladdin contact component keeps real project enquiries separately through the existing Brevo-backed service. The pinned Speed & Security Toolkit supplies shared hardening. Public marketing uses Clarity; private clinic screens exclude session recording. First-party engagement events contain approved categories and durations, not entered emails, passwords, patient details, URLs or video content.

## Validation and development

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpcs
python3 tools/build-hosted.py
```

Protected CI runs PHP 8.1/8.3 checks, real WordPress/MySQL workflows, role/tenant isolation, concurrent appointments, browser checks and mobile/desktop Lighthouse budgets. Public EN/AR Home and download pages use three runs per screen profile: performance/accessibility/best practices/SEO ≥95, LCP ≤2.5 s, CLS ≤0.1 and TBT ≤200 ms. Controlled CI results are separate from real visitor measurements.

Production deployment stages and verifies managed `wp-content` files only, preserving WordPress core, configuration, database and other sites. See [hosted operations](../../docs/HOSTING.md), [mobile ownership and releases](../../docs/MOBILE-APP.md), [video behavior](../../docs/VIDEO.md) and [account deletion](../../docs/ACCOUNT-DELETION.md).

## Archived prototype

Bookwell began as a fictional single-studio booking experiment in WordPress Playground. Its theme, sample-service plugin and tests remain historical source. Once SaaS mode is enabled, old public demo links redirect to the platform, the old anonymous booking API returns 410, and obsolete pages/services leave the sitemap. Sample-booking expiry rules do not apply to real clinic records. Playground is excluded from production builds.

## License

GPL-2.0-or-later.
