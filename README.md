# Bookwell clinic platform

A free, early-access clinic SaaS built with hosted WordPress, PHP and MySQL. Dentists can create a clinic, invite staff and coordinate appointments with patients in English or Arabic.

**[Open Bookwell](https://booking.aladdinpop.com/)** · **[Clinic app](https://booking.aladdinpop.com/app/)** · **[Get the app](https://booking.aladdinpop.com/downloads/)** · **[Flutter source](https://github.com/Ahmed-Aladdin-Khidr/bookwell-app)**

## Clinic workflows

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

Production deployment stages and verifies managed `wp-content` files only, preserving WordPress core, configuration, database and other sites. See [hosted operations](docs/HOSTING.md), [mobile ownership and releases](docs/MOBILE-APP.md), [video behavior](docs/VIDEO.md) and [account deletion](docs/ACCOUNT-DELETION.md).

## Archived prototype

Bookwell began as a fictional single-studio booking experiment in WordPress Playground. Its theme, sample-service plugin and tests remain historical source. Once SaaS mode is enabled, old public demo links redirect to the platform, the old anonymous booking API returns 410, and obsolete pages/services leave the sitemap. Sample-booking expiry rules do not apply to real clinic records. Playground is excluded from production builds.

## License

GPL-2.0-or-later.
