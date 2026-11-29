<?php
/**
 * Public REST API: services, slots, create booking.
 *
 * @package Bookwell
 */

namespace Bookwell;

defined( 'ABSPATH' ) || exit;

/**
 * REST routes under /wp-json/bookwell/v1.
 */
final class Rest {

	const NS = 'bookwell/v1';

	/**
	 * Register routes.
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::NS,
			'/services',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => fn() => rest_ensure_response( Plugin::services() ),
			)
		);

		register_rest_route(
			self::NS,
			'/slots',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'service' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'date'    => array(
						'required'          => true,
						'validate_callback' => array( __CLASS__, 'is_date' ),
					),
				),
				'callback'            => function ( \WP_REST_Request $r ) {
					$slots = Bookings::slots( (int) $r['service'], $r['date'] );
					return is_wp_error( $slots ) ? $slots : rest_ensure_response(
						array(
							'date'  => $r['date'],
							'slots' => $slots,
						)
					);
				},
			)
		);

		register_rest_route(
			self::NS,
			'/bookings',
			array(
				'methods'             => 'POST',
				'permission_callback' => array( __CLASS__, 'check_nonce' ),
				'args'                => array(
					'service_id' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'date'       => array(
						'required'          => true,
						'validate_callback' => array( __CLASS__, 'is_date' ),
					),
					'time'       => array(
						'required'          => true,
						'validate_callback' => fn( $v ) => null !== Slot_Calculator::minutes( (string) $v ),
					),
					'name'       => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'email'      => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_email',
					),
					'phone'      => array( 'sanitize_callback' => 'sanitize_text_field' ),
					'notes'      => array( 'sanitize_callback' => 'sanitize_textarea_field' ),
				),
				'callback'            => function ( \WP_REST_Request $r ) {
					$id = Bookings::create( $r->get_params() );
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					$service = Bookings::service( (int) $r['service_id'] );
					$start   = $r['date'] . ' ' . $r['time'];
					return new \WP_REST_Response(
						array(
							'id'       => $id,
							'service'  => $service['name'],
							'duration' => $service['duration'],
							'date'     => $r['date'],
							'time'     => $r['time'],
							'end'      => gmdate( 'H:i', strtotime( $start ) + $service['duration'] * 60 ),
							'when'     => wp_date( 'l j F Y, H:i', strtotime( $start ), new \DateTimeZone( 'UTC' ) ),
						),
						201
					);
				},
			)
		);
	}

	/**
	 * Y-m-d check.
	 *
	 * @param mixed $value Input.
	 * @return bool
	 */
	public static function is_date( $value ): bool {
		$d = \DateTimeImmutable::createFromFormat( '!Y-m-d', (string) $value );
		return $d && $d->format( 'Y-m-d' ) === $value;
	}

	/**
	 * Booking form sends the wp_rest nonce (works for guests too).
	 *
	 * @param \WP_REST_Request $r Request.
	 * @return bool
	 */
	public static function check_nonce( \WP_REST_Request $r ): bool {
		return (bool) wp_verify_nonce( $r->get_header( 'x_wp_nonce' ), 'wp_rest' );
	}
}
