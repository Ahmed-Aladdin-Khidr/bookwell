# Bookwell Appointments

A WordPress plugin for small businesses to take appointments online: services with duration and price, weekly opening hours, free-slot search, a booking form, email confirmations and an admin bookings list.

**Live demo:** https://booking.aladdinpop.com: real WordPress running in your browser via WordPress Playground (book a slot, then open wp-admin → Bookwell). Resets on reload.

## Features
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
./build.sh           # builds site/bookwell.zip for the demo
```

CI runs lint, WPCS and tests on PHP 8.1 and 8.3 for every PR. `main` is protected; merges auto-deploy the demo (`site/`) to Cloudflare Pages.

## How the demo works
`site/blueprint.json` tells WordPress Playground to install the plugin and the Bright Smile theme from `booking.aladdinpop.com`, then runs `site/demo-content.php` (embedded at build time) to add services and pages. `site/index.html` embeds it.

## License
GPL-2.0-or-later
