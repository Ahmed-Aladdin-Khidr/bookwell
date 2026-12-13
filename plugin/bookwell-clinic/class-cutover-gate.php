<?php
/**
 * Reversible clinic-only maintenance gate for a deliberate migration window.
 *
 * @package BookwellClinic
 */

namespace Bookwell\Clinic;

defined( 'ABSPATH' ) || exit;

/** Stops new clinic API requests; never changes clinical records or other routes. */
final class Cutover_Gate {
	/** Any stored marker, including malformed state, fails closed. */
	public static function frozen(): bool {
		return false !== get_option( 'bw_clinic_cutover', false );
	}
	/** Register administrator tools. */
	public static function menu(): void {
		add_management_page( __( 'Clinic migration gate', 'bookwell-clinic' ), __( 'Clinic migration gate', 'bookwell-clinic' ), 'manage_options', 'bookwell-clinic-cutover', array( self::class, 'render' ) );
	}
	/** Render status and explicit reversible controls, never personal data. */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'bookwell-clinic' ), '', array( 'response' => 403 ) );
		}
		$frozen = self::frozen();
		echo '<div class="wrap"><h1>' . esc_html__( 'Clinic migration gate', 'bookwell-clinic' ) . '</h1><p id="bookwell-clinic-gate" data-frozen="' . ( $frozen ? 'true' : 'false' ) . '">';
		echo $frozen ? esc_html__( 'New clinic API requests are paused.', 'bookwell-clinic' ) : esc_html__( 'The clinic migration gate is open.', 'bookwell-clinic' );
		echo '</p><p>' . esc_html__( 'Marketing, contact forms and analytics remain available. Pausing does not prove existing requests have finished or approve migration.', 'bookwell-clinic' ) . '</p>';
		$mode = $frozen ? 'resume' : 'pause';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bookwell_clinic_cutover"><input type="hidden" name="mode" value="' . esc_attr( $mode ) . '">';
		wp_nonce_field( 'bookwell_clinic_cutover_' . $mode );
		submit_button( $frozen ? __( 'Resume clinic API requests', 'bookwell-clinic' ) : __( 'Pause clinic API requests', 'bookwell-clinic' ) );
		echo '</form></div>';
	}
	/** Explicit administrator POST; WordPress nonce protects each direction. */
	public static function change(): void {
		$mode = sanitize_key( wp_unslash( $_POST['mode'] ?? '' ) );
		if ( ! current_user_can( 'manage_options' ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) || ! in_array( $mode, array( 'pause', 'resume' ), true ) ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'bookwell-clinic' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'bookwell_clinic_cutover_' . $mode );
		if ( 'pause' === $mode ) {
			add_option(
				'bw_clinic_cutover',
				array(
					'format'    => 1,
					'paused_at' => time(),
				),
				'',
				false
			);
		} else {
			delete_option( 'bw_clinic_cutover' );
		}
		wp_safe_redirect( admin_url( 'tools.php?page=bookwell-clinic-cutover' ) );
		exit;
	}
	/**
	 * Stop all clinic methods before identity synchronization or route callbacks.
	 *
	 * @param mixed            $result Existing pre-dispatch result.
	 * @param \WP_REST_Server  $server REST server.
	 * @param \WP_REST_Request $request Current request.
	 * @return mixed Existing result or private maintenance failure.
	 */
	public static function dispatch( $result, $server, $request ) {
		if ( preg_match( '#^/bookwell-clinic/v1(?:/|$)#', $request->get_route() ) && self::frozen() ) {
			return new \WP_Error( 'clinic_migration_pending', __( 'Clinic access is temporarily paused for migration. Please try again later.', 'bookwell-clinic' ), array( 'status' => 503 ) );
		}
		return $result;
	}
}
