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
