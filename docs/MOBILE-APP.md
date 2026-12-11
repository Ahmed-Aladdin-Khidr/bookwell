# Separate Flutter application

The Flutter client is maintained in `Ahmed-Aladdin-Khidr/bookwell-app` rather than this WordPress repository. Its `main` branch preserves the merged Android client history; iOS remains a separate feature PR. The repository migration is published before this cleanup PR is merged.

This repository owns editable WordPress marketing pages, clinic storage, REST authentication/authorization and web/PWA delivery at booking.aladdinpop.com. The app repository owns Flutter sources, Android/iOS native configuration, app tests, native CI and signed APK releases.

Both clients use the same private `/app/` and `/ar/app/` experience and the versioned `bookwell-clinic/v1` API. Server-side token verification and clinic memberships remain mandatory; moving the client does not move patient data or grant staff roles.

App release integration must retain the last successful downloads if a new build fails. The app repository will publish signed Android assets and public version/checksum metadata; the WordPress download page will consume validated release metadata. iOS simulator/development builds must never be described as publicly installable iPhone downloads. The free public iPhone route is the web/PWA.

No signing keys, passwords or service-account credentials move into either repository. Feature PRs remain separate across both repositories.
