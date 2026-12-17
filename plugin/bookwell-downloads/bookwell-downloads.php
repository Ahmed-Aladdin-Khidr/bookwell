<?php
/**
 * Plugin Name: Bookwell release downloads
 * Description: Last-good verified Android downloads and free iOS/web installation guidance.
 * Version: 0.1.0
 * Text Domain: bookwell-downloads
 * Domain Path: /languages
 *
 * @package BookwellDownloads
 */

namespace Bookwell\Downloads;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/class-release.php';
require_once __DIR__ . '/iphone-install-guide.php';
require_once __DIR__ . '/campaign-routes.php';
add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'bookwell-downloads', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
);
/** Fetch outside page rendering. Failures preserve the last verified release. */
function refresh(): void {
	$response = wp_remote_get(
		'https://github.com/Ahmed-Aladdin-Khidr/bookwell-app/releases/latest/download/release.json',
		array(
			'timeout'             => 5,
			'redirection'         => 5,
			'limit_response_size' => 20000,
		)
	);
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return; }
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $data ) || ! Release::valid( $data ) ) {
		return; }
	$previous = get_option( 'bookwell_verified_app_release', array() );
	if ( is_array( $previous ) && Release::valid( $previous ) && ( $previous['android']['versionCode'] > $data['android']['versionCode'] || ( $previous['android']['versionCode'] === $data['android']['versionCode'] && $previous['commit'] !== $data['commit'] ) ) ) {
		return; }
	update_option( 'bookwell_verified_app_release', $data, false );
}
add_filter(
	'cron_schedules',
	static function ( $schedules ) {
		$schedules['bookwell_fifteen_minutes'] = array(
			'interval' => 900,
			'display'  => __( 'Every fifteen minutes', 'bookwell-downloads' ),
		);
		return $schedules;
	}
);
add_action(
	'init',
	static function () {
		if ( ! wp_next_scheduled( 'bookwell_refresh_app_release' ) ) {
			wp_schedule_event( time() + 5, 'bookwell_fifteen_minutes', 'bookwell_refresh_app_release' );
		} }
);
add_action( 'bookwell_refresh_app_release', __NAMESPACE__ . '\\refresh' );
/** Render only validated public Android release details.
 *
 * @param bool $arabic Arabic output.
 */
function android_content( bool $arabic ): string {
	$switched = switch_to_locale( $arabic ? 'ar' : 'en_US' );
	try {
		return render_android_content();
	} finally {
		if ( $switched ) {
			restore_previous_locale();
		}
	}
}
/** Render validated release information in the current WordPress locale. */
function render_android_content(): string {
	$release = get_option( 'bookwell_verified_app_release', array() );
	$out     = '';
	if ( is_array( $release ) && Release::valid( $release ) ) {
		$apk  = $release['android'];
		$out .= '<p><a class="wp-element-button" data-bookwell-download="android" href="' . esc_url( $apk['url'] ) . '">' . esc_html( __( 'Download Bookwell for Android', 'bookwell-downloads' ) ) . '</a></p><p>' . esc_html(
			sprintf(
			/* translators: 1: app version, 2: download size in megabytes, 3: minimum Android API level. */
				__( 'Version %1$s · %2$s MB · Android API %3$s+', 'bookwell-downloads' ),
				$release['version'],
				number_format_i18n( $apk['bytes'] / 1048576, 1 ),
				number_format_i18n( $apk['minSdk'] )
			)
		) . '</p><details><summary>' . esc_html( __( 'Verify the download', 'bookwell-downloads' ) ) . '</summary><p>SHA-256</p><code style="overflow-wrap:anywhere">' . esc_html( $apk['sha256'] ) . '</code></details>';
	} else {
		$out .= '<p>' . esc_html( __( 'The verified Android download is being prepared. Use the web app now.', 'bookwell-downloads' ) ) . '</p>'; }
	return $out;
}
add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'bookwell-downloads/v1',
			'/latest',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static function ( $request ) {
					if ( ! get_transient( 'bookwell_downloads_checked' ) ) {
						set_transient( 'bookwell_downloads_checked', 1, 15 * MINUTE_IN_SECONDS );
						refresh();
					}
					$response = new \WP_REST_Response( array( 'html' => android_content( 'ar' === $request->get_param( 'language' ) ) ) );
					$response->header( 'Cache-Control', 'no-store' );
					return $response;
				},
			)
		);
	}
);
add_shortcode(
	'bookwell_downloads',
	static function () {
		$arabic = 'ar' === get_locale();
		$out    = '<section id="android" aria-label="' . esc_attr( __( 'Bookwell downloads', 'bookwell-downloads' ) ) . '"><h2>Android</h2>';
		wp_enqueue_script( 'bookwell-download-refresh', plugins_url( 'assets/downloads.js', __FILE__ ), array(), substr( hash_file( 'sha256', __DIR__ . '/assets/downloads.js' ), 0, 12 ), true );
		$out .= '<div data-bookwell-android data-endpoint="' . esc_url( rest_url( 'bookwell-downloads/v1/latest' ) ) . '" data-language="' . ( $arabic ? 'ar' : 'en' ) . '">' . android_content( $arabic ) . '</div>';
		$out .= campaign_context();
		$out .= '<p>' . esc_html( __( 'APK installation is outside Google Play. Your Android device may ask you to allow installation from your browser. Install only this signed download; future updates use the same app and signing certificate.', 'bookwell-downloads' ) ) . '</p><p>' . esc_html( __( 'Installation availability also depends on your device and region’s Android developer-verification requirements. Use the web app if APK installation is unavailable.', 'bookwell-downloads' ) ) . ' <a href="https://developer.android.com/developer-verification">' . esc_html__( 'Android installation requirements', 'bookwell-downloads' ) . '</a></p><h2>iPhone / iPad</h2><p>' . esc_html( __( 'Open Bookwell in Safari, tap Share, then Add to Home Screen. This is the free installed web app. A public native iOS download is not available.', 'bookwell-downloads' ) ) . '</p>' . iphone_install_guide() . '<h2>' . esc_html( __( 'Web app', 'bookwell-downloads' ) ) . '</h2><p><a class="wp-element-button" href="' . esc_url( 'https://app.bookwell.aladdinpop.com' . ( $arabic ? '/ar/app/' : '/app/' ) ) . '">' . esc_html( __( 'Open Bookwell', 'bookwell-downloads' ) ) . '</a></p><p>' . esc_html( __( 'Your account and clinic records stay on the same platform across supported screens. An internet connection is required.', 'bookwell-downloads' ) ) . '</p></section>';
		return $out;
	}
);

add_action(
	'bookwell_platform_setup_complete',
	static function () {
		require __DIR__ . '/migrations/downloads.php';
	}
);
