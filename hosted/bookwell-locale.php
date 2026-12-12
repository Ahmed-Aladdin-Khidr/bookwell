<?php
/**
 * Plugin Name: Bookwell public page locale
 * Description: Select a public page locale before WordPress loads its language pack.
 *
 * @package BookwellLocalization
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keep administrative, login, API and CLI locale selection with WordPress.
 *
 * Priority 1 deliberately precedes WP_Locale_Switcher (10), allowing standard
 * switch_to_locale()/restore_previous_locale() calls to override this default.
 *
 * @param string $locale Configured WordPress locale.
 * @return string
 */
function bookwell_public_page_locale( $locale ) {
	if ( ( defined( 'WP_CLI' ) && WP_CLI ) || is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $locale;
	}
	$path = wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_PATH );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Presence check only preserves WordPress REST locale handling; no request value is read.
	if ( ! is_string( $path ) || preg_match( '~/(?:wp-admin|wp-login\.php|wp-json)(?:/|$)~', $path ) || isset( $_GET['rest_route'] ) ) {
		return $locale;
	}
	return preg_match( '~^/ar(?:/|$)~', $path ) ? 'ar' : 'en_US';
}

add_filter( 'locale', 'bookwell_public_page_locale', 1 );
add_filter( 'determine_locale', 'bookwell_public_page_locale', 1 );
