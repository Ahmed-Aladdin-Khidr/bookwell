<?php
/** Bookwell platform theme, independent of the archived dental prototype.
 *
 * @package BookwellPlatform
 */

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'bookwell-platform', get_template_directory() . '/languages' );
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/theme.css' );
	}
);
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'bookwell-platform', get_theme_file_uri( 'assets/theme.css' ), array(), (string) filemtime( get_theme_file_path( 'assets/theme.css' ) ) );
	}
);

// Load the Latin face early; optional rendering prevents a late first-visit text reflow.
add_filter(
	'wp_preload_resources',
	static function ( $resources ) {
		if ( ! is_rtl() ) {
			$resources[] = array(
				'href'        => get_theme_file_uri( 'assets/fonts/plus-jakarta-sans.woff2' ),
				'as'          => 'font',
				'type'        => 'font/woff2',
				'crossorigin' => 'anonymous',
			);
		}
		return $resources;
	}
);
