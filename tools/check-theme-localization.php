<?php
/**
 * Verify translated block-pattern navigation with real WordPress rendering.
 * Usage: php tools/check-theme-localization.php /absolute/qa-wordpress /ar/.
 *
 * @package BookwellLocalization
 */
require __DIR__ . '/check-localization.php';
$bookwell_assert( 'bookwell' === get_stylesheet(), 'Activate the isolated Bookwell theme fixture before checking its patterns.' );
$bookwell_ar = 'ar' === get_locale();
$bookwell_patterns = WP_Block_Patterns_Registry::get_instance();
$bookwell_header = $bookwell_patterns->get_registered( 'bookwell/platform-header' );
$bookwell_footer = $bookwell_patterns->get_registered( 'bookwell/platform-footer' );
$bookwell_assert( is_array( $bookwell_header ) && is_array( $bookwell_footer ), 'Theme PHP patterns were not registered.' );
$bookwell_header_html = do_blocks( $bookwell_header['content'] );
$bookwell_footer_html = do_blocks( $bookwell_footer['content'] );
$bookwell_assert( str_contains( $bookwell_header_html, $bookwell_ar ? 'كيف يعمل' : 'How it works' ), 'Navigation gettext catalog did not render.' );
$bookwell_assert( str_contains( $bookwell_header_html, $bookwell_ar ? 'افتح التطبيق' : 'Open app' ), 'Header app label did not translate.' );
$bookwell_assert( str_contains( $bookwell_header_html, 'href="https://app.bookwell.aladdinpop.com' . ( $bookwell_ar ? '/ar/app/' : '/app/' ) . '"' ), 'Header app destination does not match the locale.' );
$bookwell_assert( str_contains( $bookwell_header_html, 'href="' . ( $bookwell_ar ? '/ar/#workflow' : '/#workflow' ) . '"' ), 'Navigation block JSON lost the workflow URL.' );
$bookwell_assert( str_contains( $bookwell_footer_html, $bookwell_ar ? 'الخصوصية' : 'Privacy' ), 'Footer catalog did not render.' );
$bookwell_assert( str_contains( $bookwell_footer_html, $bookwell_ar ? 'بوكوِل · من تطوير' : 'Bookwell · Built by' ), 'Developer attribution placeholder did not translate.' );
$bookwell_assert( 1 === substr_count( $bookwell_footer_html, '/app/' ) && 1 === substr_count( $bookwell_footer_html, '/privacy/' ), 'Footer repeats both languages instead of the selected locale.' );
echo wp_json_encode( array( 'themePatterns' => true, 'navigationJson' => true, 'locale' => get_locale(), 'localizedFooter' => true ) ) . "\n";
