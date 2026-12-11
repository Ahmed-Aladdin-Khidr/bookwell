# Engagement and friction insights

Bookwell records first-party, categorical screen views, action attempts/results, abandonment, load time, app errors, video connection outcomes, downloads and install events. No arbitrary strings, URLs, account IDs, names, emails, passwords, appointment IDs/details, error messages or call content are accepted.

A random per-tab session identifier is held in sessionStorage. The server stores only its daily HMAC; anonymous sessions are not people or account counts. Event IDs are HMACed and unique, so network retries do not double-count. Raw usage events expire after30days. Network addresses are HMACed only for a short-lived rate counter, never stored in the event table.

The collector accepts bounded same-origin batches and validates every event before inserting any. Recording is best effort and never blocks booking or forms. The client honors the shared annual opt-out and Do Not Track, keeps a bounded queue, uses a five-second request timeout, and retries transient failures once with the same IDs.

WordPress administrators can see aggregate engagement in Tools > Bookwell engagement. Microsoft Clarity remains a separate existing public-marketing integration; the private clinic/account/video shell excludes GTM/Clarity. Private product insights use these structured first-party events, not DOM recordings. New event values must be added to the explicit schema with corresponding tests.
