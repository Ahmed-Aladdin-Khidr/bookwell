<?php
/**
 * Clinic campaign fallback and public Android association.
 *
 * @package BookwellDownloads
 */

namespace Bookwell\Downloads;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/class-campaign-link.php';

add_action(
	'template_redirect',
	static function () {
		$path = wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_PATH );
		if ( '/.well-known/assetlinks.json' === $path ) {
			status_header( 200 );
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Cache-Control: public, max-age=300' );
			header( 'X-Content-Type-Options: nosniff' );
			echo wp_json_encode( Campaign_Link::asset_links(), JSON_UNESCAPED_SLASHES );
			exit;
		}
		$target = is_string( $path ) ? Campaign_Link::parse( $path ) : null;
		if ( $target ) {
			nocache_headers();
			header( 'Referrer-Policy: no-referrer' );
			header( 'X-Robots-Tag: noindex, nofollow' );
			wp_safe_redirect( home_url( Campaign_Link::download_path( $target['slug'], $target['language'] ) ), 303, 'Bookwell clinic campaign' );
			exit;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only campaign context; no user action is executed.
		if ( in_array( $path, array( '/downloads/', '/ar/downloads/' ), true ) && isset( $_GET['clinic'] ) ) {
			nocache_headers();
			header( 'Referrer-Policy: no-referrer' );
			header( 'X-Robots-Tag: noindex, follow' );
		}
	},
	1
);

/** Show a clinic continuation without delaying the direct APK download. */
function campaign_context(): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only selector, validated against the exact clinic slug grammar below.
	$slug = isset( $_GET['clinic'] ) && is_string( $_GET['clinic'] ) ? sanitize_text_field( wp_unslash( $_GET['clinic'] ) ) : '';
	if ( ! Campaign_Link::valid_slug( $slug ) ) {
		return '';
	}
	$language = 'ar' === get_locale() ? 'ar' : 'en';
	wp_enqueue_script( 'bookwell-clinic-campaign', plugins_url( 'assets/clinic-campaign.js', __FILE__ ), array(), substr( hash_file( 'sha256', __DIR__ . '/assets/clinic-campaign.js' ), 0, 12 ), true );
	return '<section data-bookwell-clinic-context data-clinic="' . esc_attr( $slug ) . '" data-language="' . esc_attr( $language ) . '" data-endpoint="' . esc_url( rest_url( 'bookwell-downloads/v1/clinic-context' ) ) . '"><h2>' . esc_html__( 'Continue to your clinic', 'bookwell-downloads' ) . '</h2><p data-clinic-status role="status" data-unavailable="' . esc_attr__( 'This clinic could not be verified. You can still get Bookwell below.', 'bookwell-downloads' ) . '">' . esc_html__( 'Checking this clinic’s public page…', 'bookwell-downloads' ) . '</p><div data-clinic-actions hidden><p>' . esc_html__( 'Download and install Bookwell, then return here to open your clinic. Your browser may ask before opening the app.', 'bookwell-downloads' ) . '</p><p><a class="wp-element-button" data-clinic-open-app href="' . esc_url( Campaign_Link::campaign_url( $slug, $language ) ) . '" rel="noopener noreferrer" hidden>' . esc_html__( 'Open your clinic in the installed app', 'bookwell-downloads' ) . '</a></p><p><a class="wp-element-button" href="' . esc_url( Campaign_Link::web_url( $slug, $language ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Continue to your clinic in the browser', 'bookwell-downloads' ) . '</a></p></div></section>';
}

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'bookwell-downloads/v1',
			'/clinic-context',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static function ( $request ) {
					$slug = $request->get_param( 'clinic' );
					if ( ! is_string( $slug ) || ! Campaign_Link::valid_slug( $slug ) ) {
						return new \WP_Error( 'invalid_public_clinic', '', array( 'status' => 400 ) );
					}
					// Only the current SaaS public profile endpoint. Never the retired WP
					// clinic storage, private queue endpoints or a URL from the request.
					$response = wp_remote_get(
						'https://api.bookwell.aladdinpop.com/v1/directory/' . rawurlencode( $slug ),
						array(
							'timeout'             => 3,
							'redirection'         => 0,
							'limit_response_size' => 20000,
							'headers'             => array( 'Accept' => 'application/json' ),
						)
					);
					$body = ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
					if ( ! is_array( $body ) || ( $body['slug'] ?? null ) !== $slug || ! is_array( $body['profile'] ?? null ) ) {
						return new \WP_Error( 'public_clinic_unavailable', '', array( 'status' => 404 ) );
					}
					$switched = switch_to_locale( 'ar' === $request->get_param( 'language' ) ? 'ar' : 'en_US' );
					try {
						$name = 'ar' === get_locale() && ! empty( $body['profile']['nameAr'] ) ? $body['profile']['nameAr'] : ( $body['profile']['name'] ?? '' );
						if ( ! is_string( $name ) || '' === $name || strlen( $name ) > 600 ) {
							return new \WP_Error( 'public_clinic_unavailable', '', array( 'status' => 404 ) );
						}
						$result = new \WP_REST_Response(
							array(
								'slug' => $slug,
								'name' => $name,
							)
						);
						$result->header( 'Cache-Control', 'no-store' );
						$result->header( 'Referrer-Policy', 'no-referrer' );
						return $result;
					} finally {
						if ( $switched ) {
							restore_previous_locale();
						}
					}
				},
			)
		);
	}
);
