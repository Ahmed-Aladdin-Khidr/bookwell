<?php
/**
 * Title: Contact details, hours and map
 * Slug: brightsmile/contact
 * Categories: brightsmile, contact
 * Description: Contact cards, live opening hours from Bookwell and an illustrated map.
 *
 * @package BrightSmile
 */

?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1180px"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"var:preset|spacing|50"}}}} -->
<div class="wp-block-columns">
<!-- wp:column {"width":"42%"} -->
<div class="wp-block-column" style="flex-basis:42%">
<!-- wp:group {"className":"bs-contact-card","layout":{"type":"constrained"}} -->
<div class="wp-block-group bs-contact-card">
<!-- wp:heading {"fontSize":"large"} --><h2 class="wp-block-heading has-large-font-size">Get in touch</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p><span class="bs-k">Address</span>12 Harbour Lane, Example City</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><span class="bs-k">Phone</span><a href="tel:+00000000000">+00 000 000 000</a></p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><span class="bs-k">Email</span><a href="mailto:hello@example.com">hello@example.com</a></p><!-- /wp:paragraph -->
<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/book/">Book online</a></div><!-- /wp:button --><!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="mailto:hello@example.com">Email us</a></div><!-- /wp:button --></div><!-- /wp:buttons -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"bs-contact-card","layout":{"type":"constrained"}} -->
<div class="wp-block-group bs-contact-card">
<!-- wp:heading {"fontSize":"large"} --><h2 class="wp-block-heading has-large-font-size">Opening hours</h2><!-- /wp:heading -->
<!-- wp:bookwell/hours /-->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:column -->
<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:html -->
<figure class="bs-map" aria-label="Illustrated map: Bright Smile Studio on Harbour Lane, near the park and the harbour">
<svg viewBox="0 0 600 460" role="img"><title>Map to Bright Smile Studio</title>
<rect width="600" height="460" fill="#EAF2EF"/>
<path d="M0 360 C120 330 200 400 330 370 S520 330 600 350 V460 H0Z" fill="#BFE3F0"/>
<rect x="40" y="40" width="150" height="110" rx="14" fill="#CFE8D5"/><circle cx="85" cy="85" r="16" fill="#A9D7B5"/><circle cx="140" cy="110" r="22" fill="#A9D7B5"/>
<g stroke="#fff" stroke-width="22" stroke-linecap="round" fill="none"><path d="M-10 210 H610"/><path d="M300 -10 V350"/><path d="M430 210 L560 60"/></g>
<g stroke="#E6E0D6" stroke-width="2" fill="none" stroke-dasharray="8 8"><path d="M-10 210 H610"/><path d="M300 -10 V350"/></g>
<g fill="#fff" stroke="#E6E0D6"><rect x="330" y="60" width="80" height="60" rx="8"/><rect x="330" y="240" width="110" height="70" rx="8"/><rect x="170" y="240" width="100" height="70" rx="8"/><rect x="40" y="240" width="100" height="60" rx="8"/></g>
<text x="60" y="175" font-size="14" fill="#4A5D63" font-family="sans-serif">Park</text>
<text x="470" y="420" font-size="14" fill="#4A5D63" font-family="sans-serif">Harbour</text>
<text x="20" y="200" font-size="13" fill="#4A5D63" font-family="sans-serif">Harbour Lane</text>
<g transform="translate(360 188)"><circle r="34" fill="#0E5E6F" opacity=".15"/><path d="M0 22 C-14 4 -20 -4 -20 -14 a20 20 0 0 1 40 0 c0 10 -6 18 -20 36Z" fill="#0E5E6F"/><circle cy="-14" r="7" fill="#fff"/></g>
<g transform="translate(380 140)"><rect x="0" y="-22" width="150" height="34" rx="10" fill="#fff" stroke="#E6E0D6"/><text x="12" y="0" font-size="14" font-weight="700" fill="#10232A" font-family="sans-serif">Bright Smile Studio</text></g>
</svg>
</figure>
<!-- /wp:html -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
