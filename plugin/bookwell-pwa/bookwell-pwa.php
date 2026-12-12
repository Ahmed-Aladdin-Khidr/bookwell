<?php
/**
 * Plugin Name: Bookwell installable web app
 * Description: Free standalone installation, with no offline clinic-record storage.
 * Version: 0.1.0
 *
 * @package BookwellPwa
 */

namespace Bookwell\Pwa;

defined( 'ABSPATH' ) || exit;
/** Public installation metadata, safe to cache without account information.
 *
 * @param bool $arabic Arabic locale.
 */
function manifest( bool $arabic ): array {
	return array(
		'id'               => '/bookwell',
		'name'             => $arabic ? 'بوكوِل' : 'Bookwell',
		'short_name'       => $arabic ? 'بوكوِل' : 'Bookwell',
		'lang'             => $arabic ? 'ar' : 'en',
		'dir'              => $arabic ? 'rtl' : 'ltr',
		'start_url'        => $arabic ? '/ar/app/' : '/app/',
		'scope'            => '/',
		'display'          => 'standalone',
		'background_color' => '#FBF8F3',
		'theme_color'      => '#0e5e6f',
		'icons'            => array(
			array(
				'src'     => get_theme_file_uri( 'assets/bookwell-icon-512.png' ),
				'sizes'   => '512x512',
				'type'    => 'image/png',
				'purpose' => 'any',
			),
		),
	);
}
add_action(
	'template_redirect',
	static function () {
		$path = wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_PATH );
		if ( ! in_array( $path, array( '/manifest.webmanifest', '/ar/manifest.webmanifest', '/bookwell-sw.js' ), true ) ) {
			return; }
		status_header( 200 );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Cache-Control: no-store' );
		if ( '/bookwell-sw.js' === $path ) {
			header( 'Content-Type: application/javascript; charset=UTF-8' );
			header( 'Service-Worker-Allowed: /' );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fixed local service worker source.
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fixed local worker asset.
			echo file_get_contents( __DIR__ . '/assets/sw.js' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fixed local executable asset.
		} else {
			header( 'Content-Type: application/manifest+json; charset=UTF-8' );
			echo wp_json_encode( manifest( str_starts_with( $path, '/ar/' ) ), JSON_UNESCAPED_SLASHES ); }
		exit;
	},
	-20
);
/** Shared metadata for normal marketing and the isolated private shell. */
function head(): void {
	$arabic = str_starts_with( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_PATH ), '/ar/' );
	// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Same fixed asset is used by the isolated shell, which excludes wp_head.
	printf( '<link rel="manifest" href="%s"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Bookwell"><script defer src="%s"></script>', esc_url( home_url( $arabic ? '/ar/manifest.webmanifest' : '/manifest.webmanifest' ) ), esc_url( add_query_arg( 'ver', (string) filemtime( __DIR__ . '/assets/install.js' ), plugins_url( 'assets/install.js', __FILE__ ) ) ) );
}
add_action( 'wp_head', __NAMESPACE__ . '\\head' );
