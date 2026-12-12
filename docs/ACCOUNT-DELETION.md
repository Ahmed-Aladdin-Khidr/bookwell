# Account deletion handoff

Prepare deletion on WordPress without removing records; reject owners with remaining clinics. Firebase then removes the sign-in identity. Only after identity deletion succeeds does the client confirm WordPress cleanup using the already captured, short-lived bearer token. An expired Firebase login cancels preparation and preserves clinic records.

Cleanup runs in a database transaction: remove the patient's bookings/memberships/profile and related temporary call signals, cancel remaining consultations assigned to a departing dentist, and retain completed clinical appointment history held by other patients. A one-hour hashed-identity marker rejects replayed tokens that could otherwise recreate the just-deleted profile. Preparation temporarily prevents creation of a new owned clinic. No password or token is stored in analytics or browser cache.

Cross-service deletion is not a distributed transaction. If identity deletion succeeds while the cleanup request loses connectivity, an explicit retry card keeps the cleanup credential in memory. Keep that tab open until cleanup finishes; closing it loses the retry state. The privacy/contact route remains available for a cleanup request. Never describe an unconfirmed cleanup as completed.

Validation: four client handoff tests, isolated MySQL preflight/cancel/confirm and ownership checks,26 PHP tests/95 assertions, and a real browser against the dedicated synthetic QA database. The browser mocked only the native Firebase result: stale-login rejection preserved the actual WordPress profile, successful identity deletion cleared the SDK token before server cleanup, and the old signed token could not recreate the deleted profile. No real Firebase user was deleted or emailed.
