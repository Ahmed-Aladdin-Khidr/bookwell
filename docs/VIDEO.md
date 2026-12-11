# Private consultations

Scheduled video visits and on-demand requests use standard WebRTC media with authenticated WordPress REST signalling. Patients request; the assigned dentist admits. Reception and other patients cannot read or write signals. A new admission creates a new random epoch, and completion revokes the room and removes ephemeral signals. Real appointment records remain retained. Unanswered requests become cancelled after 15 minutes.

Bookwell records no media. Camera/microphone access starts only after Join; audio-only is available. Leaving or ending a call stops its tracks. Direct peer connectivity uses public STUN; there is no TURN relay or paid service. Restrictive networks can prevent a call; the UI explains this and offers leaving the call. This is not an emergency service.

Validation: PHP workflow tests; isolated MySQL appointments/roles; four synthetic 390px browser roles; dentist-only admission, other-patient/reception denial, signal exchange, stale epoch rejection, completion revocation. Two actual browser RTCPeerConnections exchanged generated video frames over this signalling API and stopped media tracks after consultation completion. This tests generated media, not physical cameras or cross-network reliability.

Reusable acceptance scripts: tools/prepare-clinic-preview.py creates an isolated `bookwell_clinic_ci_*` database; tools/clinic-ui-fixture.php refuses all other databases and creates signed synthetic identities. The personal career repo's tools/hosting/check-clinic-roles.mjs drives the existing Chrome queue and never reloads the real account tab. No fixture tokens, keys or test configuration belong in release artifacts.
