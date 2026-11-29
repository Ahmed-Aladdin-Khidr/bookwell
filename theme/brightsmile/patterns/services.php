<?php
/**
 * Title: Services grid
 * Slug: brightsmile/services
 * Categories: brightsmile
 * Description: Live services from the Bookwell plugin with prices and Book links.
 *
 * @package BrightSmile
 */

?>
<!-- wp:group {"anchor":"services","align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1180px"}} -->
<div id="services" class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:paragraph {"className":"bs-eyebrow"} --><p class="bs-eyebrow">Services</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2 class="wp-block-heading">Care for every smile</h2><!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"muted","style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}}} --><p class="has-muted-color has-text-color" style="margin-bottom:var(--wp--preset--spacing--50)">Clear prices, no surprises. Pick a service to see free times.</p><!-- /wp:paragraph -->
<!-- wp:shortcode -->[bookwell_services book_url="/book/"]<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
