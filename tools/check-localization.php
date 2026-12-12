<?php
/**
 * Exercise real WordPress gettext/RTL/locale restoration in an isolated QA site.
 * Usage: php tools/check-localization.php /absolute/qa-wordpress /ar/.
 *
 * @package BookwellLocalization
 */

$bookwell_qa_root = realpath( $argv[1] ?? '' );
$bookwell_qa_route = $argv[2] ?? '/ar/';
if ( ! $bookwell_qa_root || ! str_contains( $bookwell_qa_root, 'bookwell' ) || ! ( str_contains( $bookwell_qa_root, 'wordpress' ) || 'bookwell-wp' === basename( $bookwell_qa_root ) ) || ! in_array( $bookwell_qa_route, array( '/', '/ar/' ), true ) ) {
	fwrite( STDERR, "Explicit isolated Bookwell WordPress path and public route required.\n" );
	exit( 1 );
}
$_SERVER['HTTP_HOST'] = '127.0.0.1';
$_SERVER['REQUEST_URI'] = $bookwell_qa_route;
$_SERVER['REQUEST_METHOD'] = 'GET';
require $bookwell_qa_root . '/wp-load.php';
load_plugin_textdomain( 'bookwell-marketing', false, 'bookwell-marketing/languages' );
$bookwell_expected_locale = '/ar/' === $bookwell_qa_route ? 'ar' : 'en_US';
$bookwell_assert = static function ( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
};
$bookwell_assert( $bookwell_expected_locale === get_locale(), 'Public route locale differs.' );
$bookwell_assert( ( 'ar' === $bookwell_expected_locale ) === is_rtl(), 'Core RTL does not match the locale.' );
$bookwell_assert( str_contains( get_language_attributes(), 'ar' === $bookwell_expected_locale ? 'dir="rtl"' : 'lang="en-US"' ), 'Core language attributes differ.' );
$bookwell_original_label = __( 'Bookwell — Clinic management platform', 'bookwell-marketing' );
$bookwell_assert( $bookwell_original_label === ( 'ar' === $bookwell_expected_locale ? 'بوكوِل — منصة إدارة العيادات' : 'Bookwell — Clinic management platform' ), 'Bundled gettext catalog/fallback failed.' );
$bookwell_other_locale = 'ar' === $bookwell_expected_locale ? 'en_US' : 'ar';
$bookwell_assert( switch_to_locale( $bookwell_other_locale ), 'WordPress could not switch to the installed language pack.' );
$bookwell_assert( $bookwell_other_locale === get_locale(), 'Route filter overrode a scoped locale switch.' );
$bookwell_assert( __( 'Bookwell — Clinic management platform', 'bookwell-marketing' ) === ( 'ar' === $bookwell_other_locale ? 'بوكوِل — منصة إدارة العيادات' : 'Bookwell — Clinic management platform' ), 'Gettext did not change after switching locale.' );
$bookwell_assert( restore_previous_locale(), 'WordPress could not restore the previous locale.' );
$bookwell_assert( $bookwell_expected_locale === get_locale() && $bookwell_original_label === __( 'Bookwell — Clinic management platform', 'bookwell-marketing' ), 'Locale or translations leaked after restoration.' );
echo wp_json_encode( array( 'locale' => get_locale(), 'rtl' => is_rtl(), 'catalog' => true, 'fallback' => true, 'scopedSwitchAndRestore' => true ) ) . "\n";
