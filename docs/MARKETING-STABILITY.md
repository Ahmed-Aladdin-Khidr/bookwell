# Marketing layout stability

The actual English mobile Lighthouse runs reported CLS0.162. A cold412px browser with 150ms latency and4x CPU slowdown reproduced the shift: the late Plus Jakarta Sans font changed the heading wrapping and CTA row height. Arabic used its system font and had zero CLS.

Preload the self-hosted Latin font through WordPress wp_preload_resources only for non-RTL pages; use optional font display so a slow first visit does not replace already-painted typography. Retain image dimensions/responsive aspect ratios and correct both malformed hero alt attributes. The same cold browser probe then reported zero shifts. Do not replace this evidence with a universal network guarantee.

Both desktop and mobile Lighthouse jobs retain their own reports even when one fails. Budgets are unchanged. The browser regression exercises cold typography and actual visible content. Final three-run Lighthouse medians remain required for all public EN/AR/download/regional routes.
