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
add_shortcode(
	'bookwell_downloads',
	static function () {
		$arabic  = str_starts_with( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_PATH ), '/ar/' );
		$text    = static fn( $en, $ar )=>$arabic ? $ar : $en;
		$release = get_option( 'bookwell_verified_app_release', array() );
		$out     = '<section aria-label="' . esc_attr( $text( 'Bookwell downloads', 'تنزيل بوكوِل' ) ) . '"><h2>Android</h2>';
		if ( is_array( $release ) && Release::valid( $release ) ) {
			$apk  = $release['android'];
			$out .= '<p><a class="wp-element-button" data-bookwell-download="android" href="' . esc_url( $apk['url'] ) . '">' . esc_html( $text( 'Download signed Android APK', 'تنزيل ملف Android الموقّع' ) ) . '</a></p><p>' . esc_html( $text( 'Version ', 'الإصدار ' ) . $release['version'] . ' · ' . number_format( $apk['bytes'] / 1048576, 1 ) . ' MB · Android API ' . $apk['minSdk'] . '+' ) . '</p><details><summary>' . esc_html( $text( 'Verify the download', 'تحقّق من التنزيل' ) ) . '</summary><p>SHA-256</p><code style="overflow-wrap:anywhere">' . esc_html( $apk['sha256'] ) . '</code></details>';
		} else {
			$out .= '<p>' . esc_html( $text( 'The verified Android download is being prepared. Use the web app now.', 'جارٍ تجهيز تنزيل Android الموثّق. استخدم تطبيق الويب الآن.' ) ) . '</p>'; }
		$out .= '<p>' . esc_html( $text( 'APK installation is outside Google Play. Your Android device may ask you to allow installation from your browser. Install only this signed download; future updates use the same app and signing certificate.', 'التثبيت خارج Google Play. قد يطلب الجهاز السماح بالتثبيت من المتصفح. ثبّت هذا الملف الموقّع فقط؛ تستخدم التحديثات التطبيق وشهادة التوقيع نفسيهما.' ) ) . '</p><h2>iPhone / iPad</h2><p>' . esc_html( $text( 'Open Bookwell in Safari, tap Share, then Add to Home Screen. This is the free installed web app. A public native iOS download is not available.', 'افتح بوكوِل في Safari، ثم مشاركة، ثم إضافة إلى الشاشة الرئيسية. هذا تطبيق الويب المجاني القابل للتثبيت. لا يتوفر تنزيل عام لتطبيق iOS أصلي.' ) ) . '</p><h2>' . esc_html( $text( 'Web app', 'تطبيق الويب' ) ) . '</h2><p><a class="wp-element-button" href="' . esc_url( home_url( $arabic ? '/ar/app/' : '/app/' ) ) . '">' . esc_html( $text( 'Open Bookwell', 'افتح بوكوِل' ) ) . '</a></p><p>' . esc_html( $text( 'Your account and clinic records stay on the same platform across supported screens. An internet connection is required.', 'حسابك وبيانات عيادتك على المنصة نفسها عبر الشاشات المدعومة. يلزم الاتصال بالإنترنت.' ) ) . '</p></section>';
		return $out;
	}
);

add_action(
	'bookwell_platform_setup_complete',
	static function () {
		require __DIR__ . '/migrations/downloads.php';
	}
);
