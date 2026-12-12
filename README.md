# Bookwell Appointments + Bright Smile theme

A complete WordPress website for a (fictional) dental studio: a **custom block theme** and an **appointment booking plugin**, built from scratch.

**Live demo:** https://booking.aladdinpop.com. Server-hosted WordPress with a custom booking plugin and block theme. Explore the site and try a fictional booking; administrator access is private.

| Home | Service page | Booking |
|---|---|---|
| ![Home](docs/screenshots/home.png) | ![Service](docs/screenshots/service.png) | ![Booking](docs/screenshots/booking.png) |

| Confirmation | Contact (live hours) | Mobile |
|---|---|---|
| ![Confirmation](docs/screenshots/confirmation.png) | ![Contact](docs/screenshots/contact.png) | ![Mobile](docs/screenshots/mobile.png) |

**Performance checks:** every PR tests real WordPress/MySQL, mobile/desktop layouts, concurrent booking, real enquiry UI and Lighthouse. Separate mobile and desktop median budgets: performance/accessibility/best practices/SEO ≥95, LCP ≤2.5 s, CLS ≤0.1 and TBT ≤200 ms across three runs on Home and Book. These are controlled CI measurements, separate from real visitor results.

## Theme: Bright Smile
- Block theme (`theme.json` v3): palette, fluid type and spacing, self-hosted Plus Jakarta Sans (OFL)
- Templates: home, page, landing (full width), services archive, single service, 404
- Block patterns: hero, trust numbers, services, why us, testimonials, CTA, page hero, about story, team, contact (+ illustrated map)
- Sticky header with mobile menu, accessible focus styles, SEO meta / Open Graph (steps aside for SEO plugins)

## Plugin: Bookwell
- **Services** post type with duration and price
- **Opening hours** per weekday, slot step, how many days ahead people can book
- **Free-slot engine** (`Slot_Calculator`): pure PHP, unit tested; respects closing time, existing bookings, past times
- **No double booking:** each booking re-checks the slot inside a per-day MySQL lock (`GET_LOCK`); SQLite falls back to its own write lock
- **REST API** (`/wp-json/bookwell/v1`): `GET /services`, `GET /slots?service=&date=`, `POST /bookings` (nonce-protected)
- **`[bookwell]` shortcode**: accessible form, vanilla JS, no jQuery; `?service=<id>` preselects a service
- **`bookwell/services` block** (or `[bookwell_services book_url="/book/"]`): service cards with duration, price and a Book link
- **Admin:** bookings list with cancel, settings page; all actions capability- and nonce-checked
- **`bookwell/hours` block:** opening hours from settings with today highlighted and an Open now / Closed now badge (compact mode groups days for footers)
- **Booking flow:** three steps, next 14 open days as buttons, confirmation screen with an add-to-calendar (.ics) file
- **HTML emails** to the customer and the business (plain-text fallback, `bookwell_email_html` filter), with a preview screen in wp-admin; `bookwell_booking_created` action for integrations

## Development
```bash
composer install
vendor/bin/phpunit   # unit tests
vendor/bin/phpcs     # WordPress Coding Standards
python3 tools/build-hosted.py  # deterministic hosted WordPress release
```

CI runs lint, WPCS and tests on PHP 8.1 and 8.3, then real WordPress/MySQL browser and Lighthouse checks. `main` is protected; production deployment waits for all checks and uploads only the built Bookwell files to the isolated InfinityFree directory. WordPress core, configuration, database and other sites are outside the release. Deployment stages and verifies checksums, activates the loader last, and retains rollback files as a private Actions artifact. See [hosted operations](docs/HOSTING.md).

## Hosting and archived prototype
Production is WordPress/PHP/MySQL on InfinityFree, deployed only by the hosted GitHub Actions pipeline. Cloudflare remains the domain's DNS/proxy; Bookwell Pages Git builds, branch previews and PR comments are disabled.

The old browser-based Playground files are historical source, excluded from the hosted release. They are not built by CI or supported as the public runtime. The shared tracking snippet is still extracted from site/index.html by the hosted builder until it is moved into a dedicated source file.

## License
GPL-2.0-or-later

Shared capabilities: the pinned Speed & Security Toolkit hardens the demo; the shared Aladdin contact component stores real enquiries through the existing Brevo-backed service. Demo bookings remain fictional and temporary, while their non-PII completion events are tracked separately from genuine enquiries.

## Mobile app

Flutter Android/iOS development and native CI live in [bookwell-app](https://github.com/Ahmed-Aladdin-Khidr/bookwell-app). This repository remains the WordPress website and clinic API. See [the ownership and release contract](docs/MOBILE-APP.md).
