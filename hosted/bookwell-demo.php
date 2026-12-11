<?php
/**
 * Plugin Name: Bookwell hosted demo
 * Description: Repeatable bootstrap and privacy controls for the fictional Bookwell demo.
 * Version: 1.0.0
 */
defined( 'ABSPATH' ) || exit;
$bookwell_host = strtolower( explode( ':', $_SERVER['HTTP_HOST'] ?? '' )[0] );
if ( 'booking.aladdinpop.com' !== $bookwell_host && ! ( defined( 'BOOKWELL_LOCAL_DEMO' ) && BOOKWELL_LOCAL_DEMO ) ) {
	return;
}
define( 'BOOKWELL_HOSTED_DEMO', true );
// Bookwell suppresses only its fictional booking emails; real enquiries use the shared Brevo service.
add_action( 'plugins_loaded', function () {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	if ( ! class_exists( '\Bookwell\Plugin' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$result = activate_plugin( 'bookwell/bookwell.php' );
		if ( is_wp_error( $result ) ) {
			wp_die( 'Bookwell deployment is incomplete.', 'Deployment unavailable', array( 'response' => 503 ) );
		}
	}
	foreach ( array( 'speed-security-toolkit/speed-security-toolkit.php', 'aladdin-site-tools/aladdin-site-tools.php', 'bookwell-usage/bookwell-usage.php' ) as $plugin ) {
		if ( ! is_plugin_active( $plugin ) ) {
			$result = activate_plugin( $plugin );
			if ( is_wp_error( $result ) ) { wp_die( 'A shared plugin could not be activated.', 'Deployment unavailable', array( 'response' => 503 ) ); }
		}
	}
}, 1 );
add_action( 'init', function () {
	if ( get_option( 'bookwell_demo_seed_version' ) ) {
		return;
	}
	// Atomic option lock prevents two first visitors from seeding concurrently.
	if ( ! add_option( 'bookwell_demo_seed_lock', time(), '', false ) ) {
		wp_die( 'Demo setup is in progress. Please refresh shortly.', 'Setup', array( 'response' => 503 ) );
	}
	try {
		if ( 'brightsmile' !== get_stylesheet() ) {
			switch_theme( 'brightsmile' );
		}
		update_option( 'blogname', 'Bright Smile Studio' );
		update_option( 'blogdescription', 'A fictional dental studio demo: explore services and try online appointment booking.' );
		update_option( 'timezone_string', 'UTC' );
		update_option( 'users_can_register', 0 );
		update_option( 'default_comment_status', 'closed' );
		require __DIR__ . '/bookwell-demo/seed.php';
	} finally {
		delete_option( 'bookwell_demo_seed_lock' );
	}
}, 20 );
add_filter( 'rest_request_before_callbacks', function ( $response, $handler, $request ) {
	if ( '/bookwell/v1/bookings' !== $request->get_route() || 'POST' !== $request->get_method() ) {
		return $response;
	}
	// These fields are not needed to demonstrate availability or double-booking prevention.
	$request->set_param( 'name', 'Demo visitor' );
	$request->set_param( 'email', 'demo@example.com' );
	$request->set_param( 'phone', '' );
	$request->set_param( 'notes', '' );
	return $response;
}, 10, 3 );
add_action( 'init', function () {
	if ( get_transient( 'bookwell_demo_retention_checked' ) ) {
		return;
	}
	global $wpdb;
	if ( ! get_option( 'bookwell_demo_seed_version' ) ) {
		return;
	}
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . \Bookwell\Bookings::table() . ' WHERE created_at < %s', gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );
	set_transient( 'bookwell_demo_retention_checked', 1, HOUR_IN_SECONDS );
}, 30 );
add_filter( 'rest_post_dispatch', function ( $response, $server, $request ) {
	if ( str_starts_with( $request->get_route(), '/bookwell/v1/' ) ) {
		$response->header( 'Cache-Control', 'no-store, private, max-age=0' );
	}
	return $response;
}, 10, 3 );
add_action( 'template_redirect', function () {
	if ( is_page( 'book' ) || is_user_logged_in() ) {
		nocache_headers();
	}
} );
add_action( 'wp_head', function () {
	echo '<meta name="bookwell-runtime" content="hosted-wordpress">' . "\n";
	$release = json_decode( file_get_contents( __DIR__ . '/bookwell-demo/release.json' ), true );
	printf( '<meta name="bookwell-release" content="%s">' . "\n", esc_attr( $release['commit'] ?? 'unknown' ) );
	if ( file_exists( __DIR__ . '/bookwell-demo/tracking.php' ) ) {
		require __DIR__ . '/bookwell-demo/tracking.php';
	}
}, 1 );
add_action( 'wp_body_open', function () {
	if ( get_option( 'bookwell_saas_enabled' ) && ! is_page( 'book' ) ) { return; }
	echo '<div class="bookwell-demo-notice" style="padding:8px 16px;text-align:center;background:#eff8ff;color:#163b54;font:13px/1.5 system-ui">Fictional booking demo · No booking emails sent · Use made-up details · Demo bookings expire after 24 hours</div>';
} );
