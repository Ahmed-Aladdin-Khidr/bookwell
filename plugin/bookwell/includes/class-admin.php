<?php
/**
 * Admin: menu, bookings list, settings, service meta box.
 *
 * @package Bookwell
 */

namespace Bookwell;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
final class Admin {

	const DAYS = array(
		1 => 'Monday',
		2 => 'Tuesday',
		3 => 'Wednesday',
		4 => 'Thursday',
		5 => 'Friday',
		6 => 'Saturday',
		7 => 'Sunday',
	);

	/**
	 * Hooks.
	 */
	public static function boot(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_bookwell_cancel', array( __CLASS__, 'handle_cancel' ) );
		add_action( 'admin_post_bookwell_settings', array( __CLASS__, 'handle_settings' ) );
		add_action( 'add_meta_boxes_bookwell_service', array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post_bookwell_service', array( __CLASS__, 'save_meta' ) );
	}

	/**
	 * Menu.
	 */
	public static function menu(): void {
		add_menu_page( __( 'Bookings', 'bookwell' ), __( 'Bookwell', 'bookwell' ), 'manage_options', 'bookwell', array( __CLASS__, 'bookings_page' ), 'dashicons-calendar-alt', 26 );
		add_submenu_page( 'bookwell', __( 'Bookings', 'bookwell' ), __( 'Bookings', 'bookwell' ), 'manage_options', 'bookwell', array( __CLASS__, 'bookings_page' ) );
		add_submenu_page( 'bookwell', __( 'Settings', 'bookwell' ), __( 'Settings', 'bookwell' ), 'manage_options', 'bookwell-settings', array( __CLASS__, 'settings_page' ) );
		add_submenu_page( 'bookwell', __( 'Email preview', 'bookwell' ), __( 'Email preview', 'bookwell' ), 'manage_options', 'bookwell-email', array( __CLASS__, 'email_page' ) );
	}

	/**
	 * Bookings table.
	 */
	public static function bookings_page(): void {
		$names = wp_list_pluck( Plugin::services(), 'name', 'id' );
		echo '<div class="wrap"><h1>' . esc_html__( 'Bookings', 'bookwell' ) . '</h1>';
		echo '<table class="widefat striped"><thead><tr><th>#</th><th>' . esc_html__( 'When', 'bookwell' ) . '</th><th>' . esc_html__( 'Service', 'bookwell' ) . '</th><th>' . esc_html__( 'Customer', 'bookwell' ) . '</th><th>' . esc_html__( 'Status', 'bookwell' ) . '</th><th></th></tr></thead><tbody>';
		$rows = Bookings::latest();
		if ( ! $rows ) {
			echo '<tr><td colspan="6">' . esc_html__( 'No bookings yet.', 'bookwell' ) . '</td></tr>';
		}
		foreach ( $rows as $b ) {
			$cancel = wp_nonce_url( admin_url( 'admin-post.php?action=bookwell_cancel&id=' . (int) $b['id'] ), 'bookwell_cancel_' . (int) $b['id'] );
			printf(
				'<tr><td>%d</td><td>%s</td><td>%s</td><td>%s<br><a href="mailto:%s">%s</a> %s</td><td>%s</td><td>%s</td></tr>',
				(int) $b['id'],
				esc_html( substr( $b['starts_at'], 0, 16 ) ),
				esc_html( $names[ $b['service_id'] ] ?? '#' . $b['service_id'] ),
				esc_html( $b['name'] ),
				esc_attr( $b['email'] ),
				esc_html( $b['email'] ),
				esc_html( $b['phone'] ),
				esc_html( $b['status'] ),
				'confirmed' === $b['status'] ? '<a href="' . esc_url( $cancel ) . '">' . esc_html__( 'Cancel', 'bookwell' ) . '</a>' : ''
			);
		}
		echo '</tbody></table></div>';
	}

	/**
	 * Cancel action.
	 */
	public static function handle_cancel(): void {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'bookwell_cancel_' . $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'bookwell' ) );
		}
		Bookings::cancel( $id );
		wp_safe_redirect( admin_url( 'admin.php?page=bookwell' ) );
		exit;
	}

	/**
	 * Opening hours form.
	 */
	public static function settings_page(): void {
		$s = Plugin::settings();
		echo '<div class="wrap"><h1>' . esc_html__( 'Bookwell settings', 'bookwell' ) . '</h1><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'bookwell_settings' );
		echo '<input type="hidden" name="action" value="bookwell_settings"><table class="form-table">';
		foreach ( self::DAYS as $n => $day ) {
			$h = $s['hours'][ $n ] ?? array( '', '' );
			printf(
				'<tr><th>%s</th><td><input type="time" name="hours[%d][0]" value="%s"> – <input type="time" name="hours[%d][1]" value="%s"> <span class="description">%s</span></td></tr>',
				esc_html( $day ),
				(int) $n,
				esc_attr( $h[0] ),
				(int) $n,
				esc_attr( $h[1] ),
				esc_html__( 'leave empty = closed', 'bookwell' )
			);
		}
		printf( '<tr><th>%s</th><td><input type="number" min="5" max="240" name="step" value="%d"> min</td></tr>', esc_html__( 'Slot every', 'bookwell' ), (int) $s['step'] );
		printf( '<tr><th>%s</th><td><input type="number" min="1" max="365" name="days_ahead" value="%d"></td></tr>', esc_html__( 'Days bookable ahead', 'bookwell' ), (int) $s['days_ahead'] );
		printf( '<tr><th>%s</th><td><input type="email" name="notify_email" value="%s" class="regular-text"></td></tr>', esc_html__( 'Notify email', 'bookwell' ), esc_attr( $s['notify_email'] ) );
		echo '</table>';
		submit_button();
		echo '</form></div>';
	}

	/**
	 * Save settings.
	 */
	public static function handle_settings(): void {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'bookwell_settings' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'bookwell' ) );
		}
		$hours = array();
		$raw   = isset( $_POST['hours'] ) && is_array( $_POST['hours'] ) ? wp_unslash( $_POST['hours'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated per field below.
		foreach ( self::DAYS as $n => $day ) {
			$open  = sanitize_text_field( $raw[ $n ][0] ?? '' );
			$close = sanitize_text_field( $raw[ $n ][1] ?? '' );
			if ( null !== Slot_Calculator::minutes( $open ) && null !== Slot_Calculator::minutes( $close ) ) {
				$hours[ $n ] = array( $open, $close );
			}
		}
		update_option(
			Plugin::OPTION,
			array(
				'hours'        => $hours,
				'step'         => max( 5, min( 240, absint( $_POST['step'] ?? 30 ) ) ),
				'days_ahead'   => max( 1, min( 365, absint( $_POST['days_ahead'] ?? 30 ) ) ),
				'notify_email' => sanitize_email( wp_unslash( $_POST['notify_email'] ?? '' ) ),
			)
		);
		wp_safe_redirect( admin_url( 'admin.php?page=bookwell-settings&updated=1' ) );
		exit;
	}

	/**
	 * Duration/price box.
	 *
	 * @param \WP_Post $post Service.
	 */
	public static function meta_box( \WP_Post $post ): void {
		add_meta_box(
			'bookwell_service',
			__( 'Booking details', 'bookwell' ),
			function ( $post ) {
				wp_nonce_field( 'bookwell_service', 'bookwell_service_nonce' );
				printf( '<p><label>%s <input type="number" min="5" max="480" name="bookwell_duration" value="%d"> min</label></p>', esc_html__( 'Duration', 'bookwell' ), (int) get_post_meta( $post->ID, 'bookwell_duration', true ) ? (int) get_post_meta( $post->ID, 'bookwell_duration', true ) : 30 );
				printf( '<p><label>%s <input type="number" min="0" name="bookwell_price" value="%d"></label></p>', esc_html__( 'Price', 'bookwell' ), (int) get_post_meta( $post->ID, 'bookwell_price', true ) );
			},
			null,
			'side'
		);
	}

	/**
	 * Save duration/price.
	 *
	 * @param int $post_id Service ID.
	 */
	public static function save_meta( int $post_id ): void {
		if ( ! isset( $_POST['bookwell_service_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['bookwell_service_nonce'] ), 'bookwell_service' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, 'bookwell_duration', max( 5, min( 480, absint( $_POST['bookwell_duration'] ?? 30 ) ) ) );
		update_post_meta( $post_id, 'bookwell_price', absint( $_POST['bookwell_price'] ?? 0 ) );
	}

	/**
	 * Shows the customer confirmation email with sample data.
	 */
	public static function email_page(): void {
		$html = Email::html(
			__( 'See you soon, Alex!', 'bookwell' ),
			__( 'Your appointment is confirmed. Here are the details:', 'bookwell' ),
			array(
				__( 'Service', 'bookwell' )   => 'Teeth cleaning',
				__( 'When', 'bookwell' )      => wp_date( get_option( 'date_format' ) . ' · ' . get_option( 'time_format' ), strtotime( 'tomorrow 09:30' ) ),
				__( 'Length', 'bookwell' )    => '45 min',
				__( 'Reference', 'bookwell' ) => '#42',
			)
		);
		echo '<div class="wrap"><h1>' . esc_html__( 'Email preview', 'bookwell' ) . '</h1><p>' . esc_html__( 'What customers receive after booking (sample data).', 'bookwell' ) . '</p>';
		echo '<iframe title="' . esc_attr__( 'Email preview', 'bookwell' ) . '" style="width:100%;max-width:640px;height:620px;border:1px solid #dcdcde;border-radius:8px;background:#fff" srcdoc="' . esc_attr( $html ) . '"></iframe></div>';
	}
}
