<?php
/**
 * Title: Home hero
 * Slug: brightsmile/hero
 * Categories: brightsmile, banner
 * Description: Headline, intro, two buttons and a "next free slot" card.
 *
 * @package BrightSmile
 */

?>
<!-- wp:group {"align":"full","className":"bs-hero","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1180px"}} -->
<div class="wp-block-group alignfull bs-hero" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:columns {"verticalAlignment":"center","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|60"}}}} -->
<div class="wp-block-columns are-vertically-aligned-center">
<!-- wp:column {"verticalAlignment":"center","width":"56%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:56%">
<!-- wp:paragraph {"className":"bs-eyebrow"} --><p class="bs-eyebrow">Family &amp; cosmetic dentistry</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">Healthy smiles, booked in under a minute.</h1><!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"muted","fontSize":"large"} --><p class="has-muted-color has-text-color has-large-font-size">Gentle check-ups, cleanings and whitening from a calm, modern studio. See real free times and book online, day or night.</p><!-- /wp:paragraph -->
<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|40"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--40)">
<!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/book/">Book a visit</a></div><!-- /wp:button -->
<!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#services">See services</a></div><!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</div>
<!-- /wp:column -->
<!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center">
<!-- wp:html -->
<div class="bs-hero-card" aria-hidden="true">
	<div class="bs-hero-art">
		<svg viewBox="0 0 320 220" role="presentation"><defs><linearGradient id="bsg" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="#3AB4A0"/><stop offset="1" stop-color="#0E5E6F"/></linearGradient></defs><rect width="320" height="220" rx="22" fill="url(#bsg)"/><circle cx="262" cy="46" r="62" fill="#fff" opacity=".08"/><circle cx="40" cy="200" r="80" fill="#fff" opacity=".07"/><path d="M118 70c0-14 11-21 22-21 8 0 13 4 20 4s12-4 20-4c11 0 22 7 22 21 0 22-9 33-12 59-2 15-6 32-15 32-10 0-8-32-15-32s-5 32-15 32c-9 0-13-17-15-32-3-26-12-37-12-59Z" fill="#FBF8F3"/><path d="M226 92l6 12 13 2-9 9 2 13-12-6-12 6 2-13-9-9 13-2Z" fill="#FBF8F3" opacity=".9"/></svg>
	</div>
	<div class="bs-hero-slot">
		<span class="bs-dot"></span>
		<div><strong>Next free slot</strong><br><span>Tomorrow · 09:30 · Cleaning</span></div>
	</div>
	<div class="bs-hero-rating"><strong>4.9</strong> ★★★★★<br><span>from 600+ reviews</span></div>
</div>
<!-- /wp:html -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->
