<?php
/**
 * Demo content for the Playground site (embedded into blueprint.json by build.sh).
 * Fictional business; safe to publish.
 */
if ( ! defined( 'ABSPATH' ) ) {
	require '/wordpress/wp-load.php';
}
if ( get_option( 'bookwell_demo_seed_version' ) ) {
	return;
}

/**
 * Seed posts by stable type/slug so a retry cannot create duplicates.
 *
 * @param array $post Post fields.
 * @return int Post ID.
 */
function bookwell_demo_upsert_post( array $post ): int {
	$existing = get_page_by_path( $post['post_name'], OBJECT, $post['post_type'] );
	if ( $existing ) {
		$post['ID'] = $existing->ID;
	}
	$id = wp_insert_post( $post, true );
	if ( is_wp_error( $id ) ) {
		throw new \RuntimeException( 'Demo content could not be saved.' );
	}
	return (int) $id;
}

$faq = function ( array $items ) {
	$out = '<!-- wp:heading --><h2 class="wp-block-heading">Questions</h2><!-- /wp:heading -->';
	foreach ( $items as $q => $a ) {
		$out .= '<!-- wp:details --><details class="wp-block-details"><summary>' . esc_html( $q ) . '</summary><!-- wp:paragraph --><p>' . esc_html( $a ) . '</p><!-- /wp:paragraph --></details><!-- /wp:details -->';
	}
	return $out;
};
$list = function ( array $items ) {
	return '<!-- wp:list --><ul class="wp-block-list">' . implode( '', array_map( fn( $i ) => '<!-- wp:list-item --><li>' . esc_html( $i ) . '</li><!-- /wp:list-item -->', $items ) ) . '</ul><!-- /wp:list -->';
};
$section = fn( $h, $p ) => '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html( $h ) . '</h2><!-- /wp:heading --><!-- wp:paragraph --><p>' . esc_html( $p ) . '</p><!-- /wp:paragraph -->';

$services = array(
	array(
		'title'    => 'Consultation',
		'slug'     => 'consultation',
		'minutes'  => 30,
		'price'    => 0,
		'excerpt'  => 'Free first visit to talk through your goals.',
		'about'    => 'A relaxed first visit. We look, listen and give you a clear plan with prices before anything else happens.',
		'includes' => array( 'Full check of teeth and gums', 'Digital photos to show you what we see', 'Written plan with prices', 'Time for every question' ),
		'faq'      => array(
			'Is it really free?'     => 'Yes. The first consultation is free with no obligation to book treatment.',
			'Will you take X-rays?'  => 'Only if needed, and we tell you the price first.',
		),
	),
	array(
		'title'    => 'Teeth cleaning',
		'slug'     => 'teeth-cleaning',
		'minutes'  => 45,
		'price'    => 60,
		'excerpt'  => 'Scale and polish by our hygienist.',
		'about'    => 'A gentle professional clean that removes plaque and stains and keeps gums healthy. Most people need one every six months.',
		'includes' => array( 'Scale to remove tartar', 'Polish to lift surface stains', 'Gum health check', 'Brushing and flossing tips' ),
		'faq'      => array(
			'Does it hurt?'          => 'Most patients feel only light pressure. Tell us if anything is sensitive and we adjust.',
			'How often should I come?' => 'Every six months for most people; your hygienist will suggest what suits you.',
		),
	),
	array(
		'title'    => 'Whitening session',
		'slug'     => 'whitening',
		'minutes'  => 90,
		'price'    => 180,
		'excerpt'  => 'In-chair whitening with take-home kit.',
		'about'    => 'Brighter teeth in one visit with professional gel and light, plus custom trays to keep the shade at home.',
		'includes' => array( 'Shade check before and after', 'In-chair whitening session', 'Custom take-home trays', 'Two refill gels' ),
		'faq'      => array(
			'How long does it last?' => 'Usually one to three years, depending on coffee, tea and smoking.',
			'Will my teeth be sensitive?' => 'Some people feel mild sensitivity for a day or two. We use a desensitising gel to help.',
		),
	),
);

foreach ( $services as $s ) {
	$content = $section( 'About this treatment', $s['about'] )
		. '<!-- wp:heading --><h2 class="wp-block-heading">What\'s included</h2><!-- /wp:heading -->' . $list( $s['includes'] )
		. $section( 'How it works', 'Pick a free time online, see your confirmation on screen, and arrive five minutes early. Need to change? Use another fictional slot to try the flow again.' )
		. $faq( $s['faq'] );
	$id = bookwell_demo_upsert_post(
		array(
			'post_type'    => 'bookwell_service',
			'post_status'  => 'publish',
			'post_title'   => $s['title'],
			'post_name'    => $s['slug'],
			'post_excerpt' => $s['excerpt'],
			'post_content' => $content,
		)
	);
	update_post_meta( $id, 'bookwell_duration', $s['minutes'] );
	update_post_meta( $id, 'bookwell_price', $s['price'] );
}

$opt              = get_option( 'bookwell_settings' );
$opt['hours'][7]  = array( '10:00', '14:00' );
update_option( 'bookwell_settings', $opt );

bookwell_demo_upsert_post(
	array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => 'book',
		'post_title'   => 'Book an appointment',
		'post_content' => '<!-- wp:paragraph --><p>Pick a service, a day and a free time. Your confirmation appears on screen. <em>Fictional demo: use made-up details. No email is sent. Bookings expire after 24 hours; administrator access is private.</em></p><!-- /wp:paragraph --><!-- wp:shortcode -->[bookwell]<!-- /wp:shortcode -->',
	)
);

foreach ( array(
	array( 'about', 'About us', '<!-- wp:group {"align":"full","className":"bs-hero bs-page-hero","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained","contentSize":"1180px"}} --><div class="wp-block-group alignfull bs-hero bs-page-hero" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--50)"><!-- wp:paragraph {"className":"bs-eyebrow"} --><p class="bs-eyebrow">About us</p><!-- /wp:paragraph --><!-- wp:heading {"level":1} --><h1 class="wp-block-heading">Gentle dentistry, since 2014</h1><!-- /wp:heading --><!-- wp:paragraph {"textColor":"muted","fontSize":"large"} --><p class="has-muted-color has-text-color has-large-font-size">A small, friendly studio that makes looking after your teeth feel easy.</p><!-- /wp:paragraph --></div><!-- /wp:group --><!-- wp:pattern {"slug":"brightsmile/about-story"} /--><!-- wp:pattern {"slug":"brightsmile/team"} /--><!-- wp:pattern {"slug":"brightsmile/testimonials"} /--><!-- wp:pattern {"slug":"brightsmile/cta"} /-->' ),
	array( 'contact', 'Contact', '<!-- wp:group {"align":"full","className":"bs-hero bs-page-hero","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained","contentSize":"1180px"}} --><div class="wp-block-group alignfull bs-hero bs-page-hero" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--50)"><!-- wp:paragraph {"className":"bs-eyebrow"} --><p class="bs-eyebrow">Contact</p><!-- /wp:paragraph --><!-- wp:heading {"level":1} --><h1 class="wp-block-heading">Come and say hello</h1><!-- /wp:heading --><!-- wp:paragraph {"textColor":"muted","fontSize":"large"} --><p class="has-muted-color has-text-color has-large-font-size">Call, email or book online. We usually reply within one working day.</p><!-- /wp:paragraph --></div><!-- /wp:group --><!-- wp:pattern {"slug":"brightsmile/contact"} /-->' ),
) as $page ) {
	$id = bookwell_demo_upsert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $page[0],
			'post_title'   => $page[1],
			'post_content' => $page[2],
		)
	);
	update_post_meta( $id, '_wp_page_template', 'page-landing' );
}

update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();
update_option( 'bookwell_demo_seed_version', 1, false );
