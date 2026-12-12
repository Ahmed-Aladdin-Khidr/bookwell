<?php
/**
 * Plugin Name: Bookwell installable web app
 * Description: Free standalone installation, with no offline clinic-record storage.
 * Version: 0.1.1
 * Text Domain: bookwell-pwa
 * Domain Path: /languages
 *
 * @package BookwellPwa
 */

namespace Bookwell\Pwa;

defined( 'ABSPATH' ) || exit;
add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'bookwell-pwa', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
);
/** Public installation metadata, safe to cache without account information.
 *
 * @param bool $arabic Arabic locale.
 */
function manifest( bool $arabic ): array {
	$switched = switch_to_locale( $arabic ? 'ar' : 'en_US' );
	try {
		return render_manifest();
	} finally {
		if ( $switched ) {
			restore_previous_locale();
		}
	}
}
/** Build public installation metadata from the current WordPress locale. */
function render_manifest(): array {
	$arabic = 'ar' === get_locale();
	return array(
		'id'               => '/bookwell',
		'name'             => __( 'Bookwell', 'bookwell-pwa' ),
		'short_name'       => __( 'Bookwell', 'bookwell-pwa' ),
		'lang'             => str_replace( '_', '-', get_locale() ),
		'dir'              => is_rtl() ? 'rtl' : 'ltr',
		'start_url'        => $arabic ? '/ar/app/' : '/app/',
		'scope'            => '/',
		'display'          => 'standalone',
		'background_color' => '#F6FAF8',
		'theme_color'      => '#176b64',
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
/** Render a generic offline document without account or clinical information.
 *
 * @param bool $arabic Requested public language.
 */
function offline_document( bool $arabic ): string {
	$switched = switch_to_locale( $arabic ? 'ar' : 'en_US' );
	try {
		return '<!doctype html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width"><meta name="robots" content="noindex"><title>' . esc_html__( 'Bookwell — Offline', 'bookwell-pwa' ) . '</title></head><body><main><h1>' . esc_html__( 'Connect to your clinic', 'bookwell-pwa' ) . '</h1><p>' . esc_html__( 'You are offline. Reconnect and reload to use Bookwell. Clinic records are not stored offline.', 'bookwell-pwa' ) . '</p><a href="' . esc_url( $arabic ? '/ar/app/' : '/app/' ) . '">' . esc_html__( 'Try again', 'bookwell-pwa' ) . '</a></main></body></html>';
	} finally {
		if ( $switched ) {
			restore_previous_locale();
		}
	}
}
/** Serialize standard gettext output once for the network-only service worker. */
function worker_source(): string {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fixed owned worker asset.
	$source = file_get_contents( __DIR__ . '/assets/sw.js' );
	return 'const bookwellOfflinePages = ' . wp_json_encode(
		array(
			'en' => offline_document( false ),
			'ar' => offline_document( true ),
		),
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
	) . ";\n" . $source;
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
			echo worker_source(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed owned executable asset with JSON-serialized gettext documents.

		} else {
			header( 'Content-Type: application/manifest+json; charset=UTF-8' );
			echo wp_json_encode( manifest( str_starts_with( $path, '/ar/' ) ), JSON_UNESCAPED_SLASHES ); }
		exit;
	},
	-20
);
/** Shared metadata for normal marketing and the isolated private shell. */
function head(): void {
	$arabic = 'ar' === get_locale();
	// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Same fixed asset is used by the isolated shell, which excludes wp_head.
	printf( '<link rel="manifest" href="%s"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="%s"><script defer src="%s"></script>', esc_url( home_url( $arabic ? '/ar/manifest.webmanifest' : '/manifest.webmanifest' ) ), esc_attr__( 'Bookwell', 'bookwell-pwa' ), esc_url( add_query_arg( 'ver', (string) filemtime( __DIR__ . '/assets/install.js' ), plugins_url( 'assets/install.js', __FILE__ ) ) ) );
}
add_action( 'wp_head', __NAMESPACE__ . '\\head' );
