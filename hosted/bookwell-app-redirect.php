<?php
/** Plugin Name: Bookwell independent app aliases
 *
 * @package BookwellAppRedirect
 */

namespace Bookwell\AppRedirect;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/bookwell-app-redirect/class-policy.php';
add_action(
	'template_redirect',
	static function () {
		if ( defined( 'BOOKWELL_LOCAL_DEMO' ) && BOOKWELL_LOCAL_DEMO && ! get_option( 'bookwell_saas_enabled' ) ) {
			return; // Preserve the separate legacy fixture before its explicit migration.
		}
		$target = Policy::target( home_url( '/' ), sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), defined( 'BOOKWELL_LOCAL_DEMO' ) && BOOKWELL_LOCAL_DEMO );
		if ( null === $target ) {
			return; }
		nocache_headers();
		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'X-Robots-Tag: noindex, nofollow, nosnippet' );
		$method = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) );
		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			header( 'Allow: GET, HEAD' );
			status_header( 405 );
			exit;
		}
 // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Pure policy fixes the destination origin to the owned React application.
		wp_redirect( $target, 302, 'Bookwell app' );
		exit;
	},
	0
);
