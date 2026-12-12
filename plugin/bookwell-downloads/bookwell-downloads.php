<?php
/**
 * Plugin Name: Bookwell release downloads
 * Description: Last-good verified Android downloads and free iOS/web installation guidance.
 * Version: 0.1.0
 *
 * @package BookwellDownloads
 */

namespace Bookwell\Downloads;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/class-release.php';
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
			'display'  => 'Every fifteen minutes',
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
	$text    = static fn( $en, $ar )=>$arabic ? $ar : $en;
	$release = get_option( 'bookwell_verified_app_release', array() );
	$out     = '';
	if ( is_array( $release ) && Release::valid( $release ) ) {
		$apk  = $release['android'];
		$out .= '<p><a class="wp-element-button" data-bookwell-download="android" href="' . esc_url( $apk['url'] ) . '">' . esc_html( $text( 'Download signed Android APK', 'تنزيل ملف Android الموقّع' ) ) . '</a></p><p>' . esc_html( $text( 'Version ', 'الإصدار ' ) . $release['version'] . ' · ' . number_format( $apk['bytes'] / 1048576, 1 ) . ' MB · Android API ' . $apk['minSdk'] . '+' ) . '</p><details><summary>' . esc_html( $text( 'Verify the download', 'تحقّق من التنزيل' ) ) . '</summary><p>SHA-256</p><code style="overflow-wrap:anywhere">' . esc_html( $apk['sha256'] ) . '</code></details>';
	} else {
		$out .= '<p>' . esc_html( $text( 'The verified Android download is being prepared. Use the web app now.', 'جارٍ تجهيز تنزيل Android الموثّق. استخدم تطبيق الويب الآن.' ) ) . '</p>'; }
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
		$arabic = str_starts_with( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_PATH ), '/ar/' );
		$text   = static fn( $en, $ar )=>$arabic ? $ar : $en;
		$out    = '<section aria-label="' . esc_attr( $text( 'Bookwell downloads', 'تنزيل بوكوِل' ) ) . '"><h2>Android</h2>';
		wp_enqueue_script( 'bookwell-download-refresh', plugins_url( 'assets/downloads.js', __FILE__ ), array(), '0.1.0', true );
		$out .= '<div data-bookwell-android data-endpoint="' . esc_url( rest_url( 'bookwell-downloads/v1/latest' ) ) . '" data-language="' . ( $arabic ? 'ar' : 'en' ) . '" style="min-height:256px">' . android_content( $arabic ) . '</div>';
		$out .= '<p>' . esc_html( $text( 'APK installation is outside Google Play. Your Android device may ask you to allow installation from your browser. Install only this signed download; future updates use the same app and signing certificate.', 'التثبيت خارج Google Play. قد يطلب الجهاز السماح بالتثبيت من المتصفح. ثبّت هذا الملف الموقّع فقط؛ تستخدم التحديثات التطبيق وشهادة التوقيع نفسيهما.' ) ) . '</p><p>' . esc_html( $text( 'Installation availability also depends on your device and region’s Android developer-verification requirements. Use the web app if APK installation is unavailable.', 'يعتمد التثبيت أيضًا على جهازك ومتطلبات التحقق من مطوّري Android في منطقتك. استخدم تطبيق الويب إذا تعذّر تثبيت الملف.' ) ) . ' <a href="https://developer.android.com/developer-verification">Android installation requirements</a></p><h2>iPhone / iPad</h2><p>' . esc_html( $text( 'Open Bookwell in Safari, tap Share, then Add to Home Screen. This is the free installed web app. A public native iOS download is not available.', 'افتح بوكوِل في Safari، ثم مشاركة، ثم إضافة إلى الشاشة الرئيسية. هذا تطبيق الويب المجاني القابل للتثبيت. لا يتوفر تنزيل عام لتطبيق iOS أصلي.' ) ) . '</p><h2>' . esc_html( $text( 'Web app', 'تطبيق الويب' ) ) . '</h2><p><a class="wp-element-button" href="' . esc_url( home_url( $arabic ? '/ar/app/' : '/app/' ) ) . '">' . esc_html( $text( 'Open Bookwell', 'افتح بوكوِل' ) ) . '</a></p><p>' . esc_html( $text( 'Your account and clinic records stay on the same platform across supported screens. An internet connection is required.', 'حسابك وبيانات عيادتك على المنصة نفسها عبر الشاشات المدعومة. يلزم الاتصال بالإنترنت.' ) ) . '</p></section>';
		return $out;
	}
);

add_action(
	'bookwell_platform_setup_complete',
	static function () {
		require __DIR__ . '/migrations/downloads.php';
	}
);
