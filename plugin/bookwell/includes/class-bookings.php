<?php
/**
 * Bookings storage (custom table) and creation rules.
 *
 * @package Bookwell
 */

namespace Bookwell;

defined( 'ABSPATH' ) || exit;

/**
 * Bookings repository.
 */
final class Bookings {

	/**
	 * Table name with prefix.
	 *
	 * @return string
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'bookwell_bookings';
	}

	/**
	 * Create or upgrade the table.
	 */
	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$table   = self::table();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				service_id bigint(20) unsigned NOT NULL,
				starts_at datetime NOT NULL,
				ends_at datetime NOT NULL,
				name varchar(100) NOT NULL,
				email varchar(100) NOT NULL,
				phone varchar(30) NOT NULL DEFAULT '',
				notes text NOT NULL,
				status varchar(20) NOT NULL DEFAULT 'confirmed',
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY starts_at (starts_at)
			) {$charset};"
		);
	}

	/**
	 * Taken ranges on a day (any service: one calendar).
	 *
	 * @param string $date Y-m-d.
	 * @return array[]
	 */
	public static function busy_on( string $date ): array {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, small indexed range.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT starts_at, ends_at FROM {$table} WHERE status = 'confirmed' AND starts_at >= %s AND starts_at < %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$date . ' 00:00:00',
				gmdate( 'Y-m-d', strtotime( $date . ' +1 day' ) ) . ' 00:00:00'
			),
			ARRAY_A
		);
		return array_map(
			fn( $r ) => array(
				'start' => substr( $r['starts_at'], 0, 16 ),
				'end'   => substr( $r['ends_at'], 0, 16 ),
			),
			$rows ? $rows : array()
		);
	}

	/**
	 * Free slots for a service on a day.
	 *
	 * @param int    $service_id Service post ID.
	 * @param string $date       Y-m-d.
	 * @return string[]|\WP_Error
	 */
	public static function slots( int $service_id, string $date ) {
		$service = self::service( $service_id );
		if ( ! $service ) {
			return new \WP_Error( 'bookwell_service', __( 'Unknown service.', 'bookwell' ), array( 'status' => 404 ) );
		}
		$s     = Plugin::settings();
		$limit = wp_date( 'Y-m-d', strtotime( '+' . (int) $s['days_ahead'] . ' days' ) );
		if ( $date > $limit ) {
			return array();
		}
		return Slot_Calculator::free_slots( $date, $s['hours'], $service['duration'], (int) $s['step'], self::busy_on( $date ), wp_date( 'Y-m-d H:i' ) );
	}

	/**
	 * Create a booking if the slot is still free.
	 *
	 * @param array $data service_id, date, time, name, email, phone, notes.
	 * @return int|\WP_Error New booking ID.
	 */
	public static function create( array $data ) {
		global $wpdb;
		$service = self::service( (int) $data['service_id'] );
		if ( ! $service ) {
			return new \WP_Error( 'bookwell_service', __( 'Unknown service.', 'bookwell' ), array( 'status' => 404 ) );
		}
		if ( ! is_email( $data['email'] ) || '' === trim( $data['name'] ) ) {
			return new \WP_Error( 'bookwell_input', __( 'Please enter your name and a valid email.', 'bookwell' ), array( 'status' => 400 ) );
		}

		// Serialise concurrent bookings for the same day so two people cannot take one slot.
		// SQLite (e.g. WordPress Playground) has no GET_LOCK and already serialises writes.
		$lock = self::uses_mysql() ? 'bookwell_' . md5( self::table() . $data['date'] ) : '';
		if ( $lock ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) {
				return new \WP_Error( 'bookwell_busy', __( 'Booking is busy. Please try again.', 'bookwell' ), array( 'status' => 503 ) );
			}
		}
		try {
			$slots = self::slots( $service['id'], $data['date'] );
			if ( is_wp_error( $slots ) ) {
				return $slots;
			}
			if ( ! in_array( $data['time'], $slots, true ) ) {
				return new \WP_Error( 'bookwell_taken', __( 'That time is no longer available. Please pick another.', 'bookwell' ), array( 'status' => 409 ) );
			}
			$start = $data['date'] . ' ' . $data['time'] . ':00';
			$end   = gmdate( 'Y-m-d H:i:s', strtotime( $start ) + $service['duration'] * 60 );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$saved = $wpdb->insert(
				self::table(),
				array(
					'service_id' => $service['id'],
					'starts_at'  => $start,
					'ends_at'    => $end,
					'name'       => sanitize_text_field( $data['name'] ),
					'email'      => sanitize_email( $data['email'] ),
					'phone'      => sanitize_text_field( $data['phone'] ?? '' ),
					'notes'      => sanitize_textarea_field( $data['notes'] ?? '' ),
					'status'     => 'confirmed',
					'created_at' => current_time( 'mysql' ),
				)
			);
			if ( false === $saved ) {
				return new \WP_Error( 'bookwell_storage', __( 'Could not save your booking. Please try again.', 'bookwell' ), array( 'status' => 503 ) );
			}
			$id = (int) $wpdb->insert_id;
		} finally {
			if ( $lock ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
			}
		}

		self::notify( $id, $service, $start, $data );
		do_action( 'bookwell_booking_created', $id, $service, $start );
		return $id;
	}

	/**
	 * True unless running on the SQLite integration.
	 *
	 * @return bool
	 */
	private static function uses_mysql(): bool {
		return ! ( defined( 'DB_ENGINE' ) && 'sqlite' === DB_ENGINE );
	}

	/**
	 * Confirmation to the customer and a copy to the business.
	 *
	 * @param int    $id      Booking ID.
	 * @param array  $service Service.
	 * @param string $start   Start datetime.
	 * @param array  $data    Form data.
	 */
	private static function notify( int $id, array $service, string $start, array $data ): void {
		$when = wp_date( get_option( 'date_format' ) . ' · ' . get_option( 'time_format' ), strtotime( $start ), new \DateTimeZone( 'UTC' ) );
		$rows = array(
			__( 'Service', 'bookwell' )   => $service['name'],
			__( 'When', 'bookwell' )      => $when,
			__( 'Length', 'bookwell' )    => sprintf( /* translators: %d: minutes */ __( '%d min', 'bookwell' ), $service['duration'] ),
			__( 'Reference', 'bookwell' ) => '#' . $id,
		);
		Email::send(
			sanitize_email( $data['email'] ),
			/* translators: %s: service name */
			sprintf( __( 'Booking confirmed: %s', 'bookwell' ), $service['name'] ),
			/* translators: %s: customer first name */
			sprintf( __( 'See you soon, %s!', 'bookwell' ), strtok( sanitize_text_field( $data['name'] ), ' ' ) ),
			__( 'Your appointment is confirmed. Here are the details:', 'bookwell' ),
			$rows
		);
		$to = Plugin::settings()['notify_email'];
		if ( is_email( $to ) ) {
			$rows[ __( 'Customer', 'bookwell' ) ] = sanitize_text_field( $data['name'] ) . ' <' . sanitize_email( $data['email'] ) . '>';
			if ( ! empty( $data['phone'] ) ) {
				$rows[ __( 'Phone', 'bookwell' ) ] = sanitize_text_field( $data['phone'] );
			}
			if ( ! empty( $data['notes'] ) ) {
				$rows[ __( 'Notes', 'bookwell' ) ] = sanitize_textarea_field( $data['notes'] );
			}
			/* translators: 1: booking id, 2: customer name */
			Email::send( $to, sprintf( __( 'New booking #%1$d from %2$s', 'bookwell' ), $id, sanitize_text_field( $data['name'] ) ), __( 'New booking', 'bookwell' ), __( 'A new appointment was just booked online.', 'bookwell' ), $rows );
		}
	}

	/**
	 * One published service.
	 *
	 * @param int $id Post ID.
	 * @return array|null
	 */
	public static function service( int $id ): ?array {
		foreach ( Plugin::services() as $s ) {
			if ( $s['id'] === $id ) {
				return $s;
			}
		}
		return null;
	}

	/**
	 * Latest bookings for the admin list.
	 *
	 * @param int $limit Max rows.
	 * @return array[]
	 */
	public static function latest( int $limit = 100 ): array {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY starts_at DESC LIMIT %d", $limit ), ARRAY_A );
		return $rows ? $rows : array();
	}

	/**
	 * Cancel a booking.
	 *
	 * @param int $id Booking ID.
	 */
	public static function cancel( int $id ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update( self::table(), array( 'status' => 'cancelled' ), array( 'id' => $id ) );
	}
}
