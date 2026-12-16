<?php
/**
 * Check real WordPress gettext and scoped downloads locale restoration.
 * Usage: php tools/check-download-localization.php /absolute/qa-wordpress /ar/.
 *
 * @package BookwellLocalization
 */
require __DIR__ . '/check-localization.php';
if ( ! function_exists( 'Bookwell\\Downloads\\android_content' ) ) {
	require $bookwell_qa_root . '/wp-content/plugins/bookwell-downloads/bookwell-downloads.php';
}
load_plugin_textdomain( 'bookwell-downloads', false, 'bookwell-downloads/languages' );
$bookwell_fixture = static function () {
	$commit = str_repeat( 'a', 40 );
	return array(
		'schema' => 1, 'version' => '0.1.0', 'commit' => $commit,
		'android' => array(
			'url' => 'https://github.com/Ahmed-Aladdin-Khidr/bookwell-app/releases/download/app-0.1.0-aaaaaaaaaaaa/bookwell-android.apk',
			'sha256' => str_repeat( 'b', 64 ), 'certificateSha256' => Bookwell\Downloads\Release::CERTIFICATE,
			'bytes' => 45000000, 'versionCode' => 1001, 'minSdk' => 24,
		),
	);
};
add_filter( 'pre_option_bookwell_verified_app_release', $bookwell_fixture );
$bookwell_before = get_locale();
$bookwell_ar = Bookwell\Downloads\android_content( true );
$bookwell_assert( str_contains( $bookwell_ar, 'تنزيل Bookwell لأندرويد' ) && str_contains( $bookwell_ar, 'الإصدار 0.1.0' ), 'Arabic download catalog did not render.' );
$bookwell_assert( $bookwell_before === get_locale(), 'Arabic rendering leaked its locale.' );
$bookwell_en = Bookwell\Downloads\android_content( false );
$bookwell_assert( str_contains( $bookwell_en, 'Download Bookwell for Android' ) && str_contains( $bookwell_en, 'Version 0.1.0' ), 'English download fallback failed.' );
$bookwell_assert( $bookwell_before === get_locale(), 'English rendering leaked its locale.' );
// App navigation belongs to the whole download shortcode, not the APK fragment.
foreach ( array( 'ar' => '/ar/app/', 'en_US' => '/app/' ) as $bookwell_locale => $bookwell_path ) {
	$bookwell_switched = switch_to_locale( $bookwell_locale );
	try {
		$bookwell_download_page = do_shortcode( '[bookwell_downloads]' );
		$bookwell_guide_title = 'ar' === $bookwell_locale ? 'Bookwell على آيفون، بالصور' : 'Bookwell on iPhone, in pictures';
		$bookwell_assert( str_contains( $bookwell_download_page, $bookwell_guide_title ), 'Screenshot guide must use the active WordPress locale.' );
		$bookwell_assert( 6 === substr_count( $bookwell_download_page, 'loading="lazy"' ), 'All six actual Safari screenshots are required.' );
		$bookwell_assert( 5 === substr_count( $bookwell_download_page, 'class="iphone-step-target"' ), 'Actual Safari controls must be highlighted.' );
		$bookwell_assert( ! str_contains( $bookwell_download_page, '.ipa' ), 'Do not advertise an unavailable native iOS download.' );
		$bookwell_assert( str_contains( $bookwell_download_page, 'href="https://app.bookwell.aladdinpop.com' . $bookwell_path . '"' ), 'Download app navigation must use the separate live origin and scoped locale.' );
	} finally {
		if ( $bookwell_switched ) {
			restore_previous_locale();
		}
	}
	$bookwell_assert( $bookwell_before === get_locale(), 'Download shortcode link check leaked its locale.' );
}
remove_filter( 'pre_option_bookwell_verified_app_release', $bookwell_fixture );
$bookwell_throw = static function () { throw new RuntimeException( 'synthetic_download_failure' ); };
add_filter( 'pre_option_bookwell_verified_app_release', $bookwell_throw );
try {
	Bookwell\Downloads\android_content( 'ar' !== $bookwell_before );
	throw new RuntimeException( 'Synthetic failure was not reached.' );
} catch ( RuntimeException $bookwell_error ) {
	$bookwell_assert( 'synthetic_download_failure' === $bookwell_error->getMessage(), 'Unexpected rendering exception.' );
} finally {
	remove_filter( 'pre_option_bookwell_verified_app_release', $bookwell_throw );
}
$bookwell_assert( $bookwell_before === get_locale(), 'Rendering failure leaked a temporary locale.' );
echo wp_json_encode( array( 'downloadsEnglish' => true, 'downloadsArabic' => true, 'exceptionRestoresLocale' => true, 'productionWrites' => false ) ) . "\n";
