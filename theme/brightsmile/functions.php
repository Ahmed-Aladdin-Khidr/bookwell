<?php
/**
 * Bright Smile theme setup.
 *
 * @package BrightSmile
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'brightsmile', get_theme_file_uri( 'assets/theme.css' ), array(), wp_get_theme()->get( 'Version' ) );
	}
);

add_action(
	'init',
	function () {
		register_block_pattern_category( 'brightsmile', array( 'label' => __( 'Bright Smile', 'brightsmile' ) ) );
	}
);

/**
 * Basic SEO meta: description, Open Graph and Twitter card.
 * Skipped when a dedicated SEO plugin is active, so it never duplicates tags.
 */
add_action(
	'wp_head',
	function () {
		if ( defined( 'BOOKWELL_MARKETING_ACTIVE' ) || defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) ) {
			return;
		}
		$title = wp_get_document_title();
		$desc  = get_bloginfo( 'description' );
		$type  = 'website';
		if ( is_post_type_archive( 'bookwell_service' ) ) {
			$desc = __( 'Services and prices: check-ups, cleaning and whitening. See free times and book online in under a minute.', 'brightsmile' );
		} elseif ( is_singular() ) {
			$post    = get_queried_object();
			$excerpt = has_excerpt( $post ) ? get_the_excerpt( $post ) : '';
			if ( ! $excerpt ) {
				// Landing pages start with a hero: use its intro line, else the first words of the content.
				$text    = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( do_blocks( $post->post_content ) ) ) );
				$excerpt = wp_trim_words( $text, 28, '…' );
			}
			$desc = $excerpt ? $excerpt : $desc;
			$type = is_front_page() ? 'website' : 'article';
		}
		if ( is_front_page() ) {
			$desc = 'Explore Bookwell, a server-hosted WordPress booking demo by Ahmed Aladdin: a custom plugin, block theme, live availability and an accessible appointment flow.';
		}
		$url  = is_singular() ? get_permalink() : ( is_post_type_archive() ? get_post_type_archive_link( get_query_var( 'post_type' ) ) : home_url( '/' ) );
		$tags = array(
			'description'         => $desc,
			'og:title'            => $title,
			'og:description'      => $desc,
			'og:type'             => $type,
			'og:url'              => $url,
			'og:site_name'        => get_bloginfo( 'name' ),
			'og:image'            => get_theme_file_uri( 'assets/og.jpg' ),
			'og:image:width'      => '1200',
			'og:image:height'     => '630',
			'og:image:alt'        => 'Bookwell: a complete WordPress booking site by Ahmed Aladdin',
			'twitter:image'       => get_theme_file_uri( 'assets/og.jpg' ),
			'twitter:card'        => 'summary_large_image',
			'twitter:title'       => $title,
			'twitter:description' => $desc,
		);
		foreach ( $tags as $key => $value ) {
			$attr = str_starts_with( $key, 'og:' ) ? 'property' : 'name';
			printf( '<meta %s="%s" content="%s">' . "\n", esc_attr( $attr ), esc_attr( $key ), esc_attr( wp_strip_all_tags( $value ) ) );
		}
		if ( is_front_page() || is_post_type_archive() ) {
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
		}
	},
	5
);

require_once __DIR__ . '/includes/demo-seo.php';
