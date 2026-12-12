# Platform marketing release

The platform uses normal editable WordPress pages and a dedicated block template; private clinic screens remain outside the theme. English and Arabic home/privacy pages replace the fictional dental-practice positioning. No clinic address, review rating or medical-provider schema is asserted. The legacy booking demonstration remains explicitly marked separately.

This feature is gated by `bookwell_saas_enabled`. The explicit WP-CLI migration `tools/install-clinic-marketing.php` creates the pages once, preserves edits on repeat runs, backs up the previous privacy content, selects the platform front page and updates the existing Contact page template. Activate bookwell-clinic and bookwell-marketing first, then run the script only after release acceptance. The file builder packages code; it does not modify production content or activate the platform.

Localized public metadata includes canonical URLs, EN/AR/x-default alternates for landing pages, software identity/zero-price offer and the existing branded favicon. Private app routes retain noindex/no-store. Page answers are visible, descriptive content; no ranking or rich-result guarantee is implied. Social preview image must be checked against the final release UI before launch.

The platform social preview uses actual anonymous public marketing and mobile sign-in screens, composed with the existing Bookwell/Aladdin scene renderer. No private clinic or account data appears. The1200×630 image is versioned by its deployed timestamp to avoid stale social-card URLs. Hold publication of Android availability claims until the signed APK release exists.
