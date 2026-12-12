<?php
/**
 * Real gettext/core locale checks for public installation/offline metadata.
 * Usage: php tools/check-pwa-localization.php /absolute/qa-wordpress /ar/.
 *
 * @package BookwellLocalization
 */
require __DIR__ . '/check-localization.php';
if ( ! function_exists( 'Bookwell\\Pwa\\manifest' ) ) {
 require $bookwell_qa_root . '/wp-content/plugins/bookwell-pwa/bookwell-pwa.php';
}
load_plugin_textdomain( 'bookwell-pwa', false, 'bookwell-pwa/languages' );
$bookwell_before = get_locale();
foreach ( array( false, true ) as $bookwell_ar ) {
 $bookwell_manifest = Bookwell\Pwa\manifest( $bookwell_ar );
 $bookwell_assert( $bookwell_manifest['name'] === ( $bookwell_ar ? 'بوكوِل' : 'Bookwell' ), 'Manifest gettext name differs.' );
 $bookwell_assert( $bookwell_manifest['lang'] === ( $bookwell_ar ? 'ar' : 'en-US' ) && $bookwell_manifest['dir'] === ( $bookwell_ar ? 'rtl' : 'ltr' ), 'Manifest does not use core locale/RTL.' );
 $bookwell_assert( $bookwell_manifest['start_url'] === ( $bookwell_ar ? '/ar/app/' : '/app/' ), 'Manifest route differs.' );
 $bookwell_document = Bookwell\Pwa\offline_document( $bookwell_ar );
 $bookwell_assert( str_contains( $bookwell_document, $bookwell_ar ? 'dir="rtl" lang="ar"' : 'lang="en-US"' ), 'Offline document language attributes differ.' );
 $bookwell_assert( str_contains( $bookwell_document, $bookwell_ar ? 'اتصل بعيادتك' : 'Connect to your clinic' ), 'Offline gettext heading differs.' );
 $bookwell_assert( str_contains( $bookwell_document, $bookwell_ar ? 'لا تُحفظ بيانات العيادة دون اتصال.' : 'Clinic records are not stored offline.' ), 'Offline privacy statement differs.' );
 $bookwell_assert( ! preg_match( '/Bearer|patient_name|email|nonce/', $bookwell_document ), 'Private fields appeared in the generic offline document.' );
 $bookwell_assert( $bookwell_before === get_locale(), 'PWA rendering leaked a temporary locale.' );
}
$bookwell_worker = Bookwell\Pwa\worker_source();
$bookwell_assert( str_starts_with( $bookwell_worker, 'const bookwellOfflinePages = ' ) && ! str_contains( $bookwell_worker, 'caches.' ), 'Worker document serialization or network-only policy differs.' );
$bookwell_assert( $bookwell_before === get_locale(), 'Worker generation leaked a temporary locale.' );
echo wp_json_encode( array( 'manifests' => true, 'offlineGettext' => true, 'coreRtl' => true, 'restoresLocale' => true, 'privateDataCached' => false ) ) . "\n";
