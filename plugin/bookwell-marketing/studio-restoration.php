<?php
/** Capability- and nonce-protected studio restoration for hosts without SSH. *
 *
 * @package BookwellMarketing
 */

namespace Bookwell\Marketing;

defined( 'ABSPATH' ) || exit;
add_action(
	'admin_menu',
	static function () {
		if ( 'booking.aladdinpop.com' !== wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) {
			return; }
		add_management_page( 'Restore original studio', 'Restore original studio', 'manage_options', 'bookwell-studio-restoration', __NAMESPACE__ . '\\studio_restoration_page' );
	}
);
/** Preview the scoped restoration controls. */
function studio_restoration_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return; }
	echo '<div class="wrap"><h1>Restore original Bright Smile Studio</h1><p>Preview first. Restore original presentation only after verifying the external backup and separate Bookwell marketing release. User and clinic records remain untouched.</p>';
	foreach ( array(
		'preview' => 'Preview restoration',
		'apply'   => 'Restore original studio',
	) as $mode => $label ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bookwell_studio_restore"><input type="hidden" name="mode" value="' . esc_attr( $mode ) . '">';
		wp_nonce_field( 'bookwell_studio_restore_' . $mode );
		submit_button( $label, 'apply' === $mode ? 'secondary' : 'primary' );
		echo '</form>';
	}
	echo '</div>';
}
add_action(
	'admin_post_bookwell_studio_restore',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Administrator required.', '', array( 'response' => 403 ) ); }
		$mode = isset( $_POST['mode'] ) && 'apply' === $_POST['mode'] ? 'apply' : 'preview';
		check_admin_referer( 'bookwell_studio_restore_' . $mode );
		define( 'BOOKWELL_RESTORE_STUDIO_ADMIN', true );
		if ( 'apply' === $mode ) {
			define( 'BOOKWELL_RESTORE_STUDIO', true ); }
		ob_start();
		try {
			require __DIR__ . '/restore-studio-operation.php';
			$result = ob_get_clean(); } catch ( \Throwable $error ) {
				ob_end_clean();
				wp_die( esc_html( $error->getMessage() ), '', array( 'response' => 409 ) ); }
			wp_die( '<pre>' . wp_kses_post( $result ) . '</pre><p><a href="' . esc_url( admin_url( 'tools.php?page=bookwell-studio-restoration' ) ) . '">Back to restoration</a></p>', 'Studio restoration', array( 'response' => 200 ) );
	}
);
