<?php
/**
 * Verify actual WordPress PHP and script catalog loading without sending enquiries.
 * Usage: php tools/check-contact-localization.php /absolute/qa-wordpress /ar/.
 *
 * @package BookwellLocalization
 */
require __DIR__ . '/check-localization.php';
load_plugin_textdomain( 'aladdin-site-tools', false, 'aladdin-site-tools/languages' );
$bookwell_ar = 'ar' === get_locale();
$bookwell_markup = aladdin_site_tools_contact_markup();
$bookwell_assert( str_contains( $bookwell_markup, $bookwell_ar ? 'تواصل مع أحمد · المزيد من المشاريع' : 'Contact Ahmed · More projects' ), 'Contact PHP catalog did not render.' );
$bookwell_assert( str_contains( $bookwell_markup, $bookwell_ar ? 'أرسل إلى أحمد' : 'Send to Ahmed' ), 'Contact submit label did not translate.' );
do_action( 'wp_enqueue_scripts' );
$bookwell_scripts = wp_scripts();
$bookwell_assert( in_array( 'aladdin-contact-i18n', $bookwell_scripts->registered['aladdin-contact']->deps, true ), 'Shared contact client can execute before the translation adapter.' );
$bookwell_assert( in_array( 'wp-i18n', $bookwell_scripts->registered['aladdin-contact-i18n']->deps, true ), 'WordPress i18n dependency is missing.' );
$bookwell_translation = $bookwell_scripts->print_translations( 'aladdin-contact-i18n', false );
if ( $bookwell_ar ) {
 $bookwell_assert( is_string( $bookwell_translation ) && str_contains( $bookwell_translation, 'setLocaleData' ), 'WordPress script JSON catalog could not load.' );
 $bookwell_assert( str_contains( $bookwell_translation, 'aladdin-site-tools' ), 'Script catalog uses a different text domain.' );
 $bookwell_assert( str_contains( $bookwell_translation, '\\u062c' ) || str_contains( $bookwell_translation, 'جارٍ' ), 'Loaded script catalog lacks Arabic feedback.' );
}
echo wp_json_encode( array( 'phpContact' => true, 'scriptCatalog' => $bookwell_ar, 'englishSourceFallback' => ! $bookwell_ar, 'dependencyOrder' => true, 'locale' => get_locale(), 'enquiriesSent' => 0 ) ) . "\n";
