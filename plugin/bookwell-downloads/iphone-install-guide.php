<?php
/** Visual iPhone installation instructions using actual owned Safari captures.
 *
 * @package BookwellDownloads
 */

namespace Bookwell\Downloads;

defined( 'ABSPATH' ) || exit;
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_page( array( 'downloads', 'ar/downloads' ) ) ) {
			wp_enqueue_style( 'bookwell-iphone-install', plugins_url( 'assets/iphone-install.css', __FILE__ ), array(), '0.1.0' );
		}
	}
);

/** Render screenshot instructions without accounts, tracking or install prompts. */
function iphone_install_guide(): string {
	$steps  = array(
		array( '01-open-safari', __( 'Open Bookwell in Safari', 'bookwell-downloads' ), __( 'Use Safari on your iPhone, then open the Bookwell link below.', 'bookwell-downloads' ) ),
		array( '02-more-menu', __( 'Tap the three dots, if needed', 'bookwell-downloads' ), __( 'If Share is already visible, go to the next step.', 'bookwell-downloads' ) ),
		array( '03-share', __( 'Tap Share', 'bookwell-downloads' ), __( 'Look for the square with an arrow pointing up.', 'bookwell-downloads' ) ),
		array( '04-view-more', __( 'Tap View More, if shown', 'bookwell-downloads' ), __( 'This opens the rest of the sharing actions. On some versions, scroll down instead.', 'bookwell-downloads' ) ),
		array( '05-add-to-home-screen', __( 'Choose Add to Home Screen', 'bookwell-downloads' ), __( 'Choose the action with the plus symbol.', 'bookwell-downloads' ) ),
		array( '06-confirm-add', __( 'Tap Add. You’re done!', 'bookwell-downloads' ), __( 'Keep Open as Web App on if shown. Bookwell will appear on your home screen.', 'bookwell-downloads' ) ),
	);
	$title  = __( 'Bookwell on iPhone, in pictures', 'bookwell-downloads' );
	$intro  = __( 'Free, without the App Store. This installs the web app; you need internet to use it.', 'bookwell-downloads' );
	$hint   = __( 'Real iPhone Safari screenshots. Your menu may look slightly different; look for the same button names.', 'bookwell-downloads' );
	$open   = __( 'Open Bookwell', 'bookwell-downloads' );
	$finish = __( 'After adding it, tap the Bookwell icon on your home screen to open it.', 'bookwell-downloads' );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fixed owned screenshot geometry; no request-derived path.
	$targets = json_decode( file_get_contents( __DIR__ . '/assets/iphone-install/targets.json' ), true );
	$targets = is_array( $targets ) ? $targets : array();
	$path    = is_rtl() ? '/ar/app/' : '/app/';
	$out     = '<section class="iphone-install-guide" id="iphone-install"><h3>' . esc_html( $title ) . '</h3><p>' . esc_html( $intro ) . '</p><p><a class="wp-element-button" href="' . esc_url( 'https://app.bookwell.aladdinpop.com' . $path ) . '">' . esc_html( $open ) . '</a></p><p>' . esc_html( $hint ) . '</p><ol class="iphone-install-steps">';
	foreach ( $steps as $index => $step ) {
		$out .= '<li><h4><span aria-hidden="true">' . esc_html( number_format_i18n( $index + 1 ) ) . '</span> ' . esc_html( $step[1] ) . '</h4><p>' . esc_html( $step[2] ) . '</p><div class="iphone-step-image"><img src="' . esc_url( plugins_url( 'assets/iphone-install/' . $step[0] . '.webp', __FILE__ ) ) . '" width="1206" height="2622" loading="lazy" decoding="async" alt="' . esc_attr( $step[1] ) . '">';
		if ( isset( $targets[ $step[0] ] ) ) {
			$box   = $targets[ $step[0] ];
			$style = 'left:' . (float) $box['x'] . '%;top:' . (float) $box['y'] . '%;width:' . (float) $box['width'] . '%;height:' . (float) $box['height'] . '%';
			$out  .= '<span class="iphone-step-target" aria-hidden="true" style="' . esc_attr( $style ) . '"></span>';
		}
		$out .= '</div></li>';
	}
	return $out . '</ol><p>' . esc_html( $finish ) . '</p></section>';
}
