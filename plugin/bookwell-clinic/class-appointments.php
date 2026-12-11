<?php
/**
 * Clinic API: every private query is scoped by verified identity and membership.
 *
 * @package BookwellClinic
 */

namespace Bookwell\Clinic;

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- indexed custom live tables; responses are private/no-store.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- identifiers come only from Store::table().
/** Appointments feature endpoints. */
final class Appointments {
	/** Register this feature API with verified bearer permissions. */
	public static function routes(): void {
		register_rest_route(
			'bookwell-clinic/v1',
			'/clinics/(?P<clinic>\d+)/slots',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'slots' ),
				'permission_callback' => array( Auth::class, 'permission' ),
			)
		);
		register_rest_route(
			'bookwell-clinic/v1',
			'/clinics/(?P<clinic>\d+)/appointments',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'book' ),
				'permission_callback' => array( Auth::class, 'permission' ),
			)
		);
		register_rest_route(
			'bookwell-clinic/v1',
			'/clinics/(?P<clinic>\d+)/appointments/(?P<appointment>\d+)/state',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'state' ),
				'permission_callback' => array( Auth::class, 'permission' ),
			)
		);
	}
	/** Availability exposes occupied times, never another patient's identity.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function slots( \WP_REST_Request $r ) {
		if ( ! Api::member( $r ) ) {
			return Api::error( 'not_allowed', 403 ); }
		global $wpdb;
		$dentist = absint( $r->get_param( 'dentist' ) );
		$member  = Store::membership( Api::id( $r ), $dentist );
		if ( ! $member || 'dentist' !== $member['role'] ) {
			return Api::error( 'invalid_dentist' ); }
		$table = Store::table( 'appointments' );
		return array( 'occupied' => $wpdb->get_results( $wpdb->prepare( "SELECT starts_at,ends_at FROM {$table} WHERE clinic_id=%d AND dentist_id=%d AND ends_at>%d AND starts_at<%d AND status NOT IN ('cancelled','completed','requested') ORDER BY starts_at LIMIT 1000", Api::id( $r ), $dentist, time(), time() + 90 * DAY_IN_SECONDS ), ARRAY_A ) );
	}
	/** Book under a tenant row lock, with a persistent retry key and collision check.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function book( \WP_REST_Request $r ) {
		$membership = Api::member( $r );
		if ( ! $membership || 'patient' !== $membership['role'] ) {
			return Api::error( 'patient_required', 403 ); }
		$data    = $r->get_json_params();
		$dentist = absint( $data['dentist_id'] ?? 0 );
		$start   = $data['starts_at'] ?? 0;
		$mode    = $data['mode'] ?? '';
		$request = $data['request_id'] ?? '';
		if ( ! is_int( $start ) || $start < time() + 300 || $start > time() + 90 * DAY_IN_SECONDS || ! in_array( $mode, array( 'clinic', 'video' ), true ) || ! is_string( $request ) || ! preg_match( '/^[a-zA-Z0-9_-]{16,64}$/', $request ) ) {
			return Api::error( 'invalid_booking' ); }
		$member = Store::membership( Api::id( $r ), $dentist );
		if ( ! $member || 'dentist' !== $member['role'] ) {
			return Api::error( 'invalid_dentist' ); }
		global $wpdb;
		$clinics = Store::table( 'clinics' );
		$table   = Store::table( 'appointments' );
		$clinic  = Api::id( $r );
		$user    = Api::user( $r );
		$end     = $start + 1800;
		$wpdb->query( 'START TRANSACTION' );
		if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$clinics} WHERE id=%d FOR UPDATE", $clinic ) ) ) {
			$wpdb->query( 'ROLLBACK' );
			return Api::error( 'clinic_not_found', 404 ); }
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT id,dentist_id,starts_at,mode FROM {$table} WHERE clinic_id=%d AND patient_id=%d AND request_id=%s", $clinic, $user, $request ), ARRAY_A );
		if ( $existing ) {
			$wpdb->query( 'ROLLBACK' );
			if ( (int) $existing['dentist_id'] !== $dentist || (int) $existing['starts_at'] !== $start || $existing['mode'] !== $mode ) {
				return Api::error( 'request_conflict', 409 ); }
			return array(
				'id'       => (int) $existing['id'],
				'replayed' => true,
			);
		}
		$overlap = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE clinic_id=%d AND (dentist_id=%d OR patient_id=%d) AND starts_at<%d AND ends_at>%d AND status NOT IN ('cancelled','completed','requested') LIMIT 1", $clinic, $dentist, $user, $end, $start ) );
		if ( $overlap ) {
			$wpdb->query( 'ROLLBACK' );
			return Api::error( 'slot_unavailable', 409 ); }
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE clinic_id=%d AND patient_id=%d AND starts_at>%d AND status NOT IN ('cancelled','completed','requested')", $clinic, $user, time() ) );
		if ( $count >= 10 ) {
			$wpdb->query( 'ROLLBACK' );
			return Api::error( 'booking_limit', 429 ); }
		$ok = $wpdb->insert(
			$table,
			array(
				'clinic_id'  => $clinic,
				'patient_id' => $user,
				'dentist_id' => $dentist,
				'starts_at'  => $start,
				'ends_at'    => $end,
				'mode'       => $mode,
				'status'     => 'scheduled',
				'ticket'     => strtoupper( bin2hex( random_bytes( 4 ) ) ),
				'request_id' => $request,
				'version'    => 1,
				'call_epoch' => '',
				'created_at' => time(),
			)
		);
		if ( false === $ok ) {
			$wpdb->query( 'ROLLBACK' );
			return Api::error( 'save_failed', 503 ); }
		$id = (int) $wpdb->insert_id;
		Store::event(
			array(
				'id'        => $id,
				'clinic_id' => $clinic,
			),
			'scheduled',
			$user
		);
		$wpdb->query( 'COMMIT' );
		return new \WP_REST_Response( array( 'id' => $id ), 201 );
	}
	/** Role, ownership, timing and optimistic version checks precede any state change.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function state( \WP_REST_Request $r ) {
		$member      = Api::member( $r );
		$appointment = Api::appointment( $r );
		if ( ! $member || ! $appointment ) {
			return Api::error( 'not_found', 404 ); }
		$user = Api::user( $r );
		$role = $member['role'];
		if ( ( 'patient' === $role && (int) $appointment['patient_id'] !== $user ) || ( 'dentist' === $role && (int) $appointment['dentist_id'] !== $user ) ) {
			return Api::error( 'not_allowed', 403 ); }
		$data    = $r->get_json_params();
		$next    = $data['status'] ?? '';
		$version = $data['version'] ?? 0;
		if ( ! is_int( $version ) || $version !== (int) $appointment['version'] ) {
			return Api::error( 'state_changed', 409 ); }
		if ( ! is_string( $next ) || ! is_int( $version ) || ! Workflow::allows( $role, $appointment['status'], $next, $appointment['mode'] ) ) {
			return Api::error( 'invalid_transition', 403 ); }
		if ( in_array( $next, array( 'arrival_requested', 'checked_in', 'waiting_room', 'in_consultation' ), true ) && ( time() < (int) $appointment['starts_at'] - 1800 || time() > (int) $appointment['ends_at'] + 7200 ) ) {
			return Api::error( 'outside_arrival_window', 409 ); }
		$epoch = 'in_consultation' === $next && 'video' === $appointment['mode'] ? bin2hex( random_bytes( 20 ) ) : '';
		global $wpdb;
		$table  = Store::table( 'appointments' );
		$locked = 'in_consultation' === $next;
		if ( $locked ) {
			$wpdb->query( 'START TRANSACTION' );
			$users   = Store::table( 'users' );
			$clinics = Store::table( 'clinics' );
			$wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$users} WHERE id=%d FOR UPDATE", $appointment['dentist_id'] ) );
			if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$clinics} WHERE id=%d FOR UPDATE", Api::id( $r ) ) ) ) {
				$wpdb->query( 'ROLLBACK' );
				return Api::error( 'clinic_not_found', 404 );
			}
			if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE dentist_id=%d AND status='in_consultation' AND id<>%d LIMIT 1", $appointment['dentist_id'], $appointment['id'] ) ) ) {
				$wpdb->query( 'ROLLBACK' );
				return Api::error( 'dentist_busy', 409 );
			}
			if ( 'requested' === $appointment['status'] && ( time() > (int) $appointment['created_at'] + 900 || $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE dentist_id=%d AND id<>%d AND starts_at<%d AND ends_at>%d AND status NOT IN ('requested','completed','cancelled') LIMIT 1", $appointment['dentist_id'], $appointment['id'], time() + 1800, time() ) ) ) ) {
				$wpdb->query( 'ROLLBACK' );
				return Api::error( 'request_unavailable', 409 );
			}
		}
		$changed = $wpdb->update(
			$table,
			array(
				'status'     => $next,
				'version'    => $version + 1,
				'call_epoch' => $epoch,
				'starts_at'  => 'requested' === $appointment['status'] && $locked ? time() : (int) $appointment['starts_at'],
				'ends_at'    => 'requested' === $appointment['status'] && $locked ? time() + 1800 : (int) $appointment['ends_at'],
			),
			array(
				'id'        => (int) $appointment['id'],
				'clinic_id' => Api::id( $r ),
				'version'   => $version,
			),
			array( '%s', '%d', '%s', '%d', '%d' ),
			array( '%d', '%d', '%d' )
		);
		if ( 1 !== $changed ) {
			if ( $locked ) {
				$wpdb->query( 'ROLLBACK' ); }
			return Api::error( 'state_changed', 409 ); }
		$wpdb->delete( Store::table( 'signals' ), array( 'appointment_id' => $appointment['id'] ), array( '%d' ) );
		Store::event( $appointment, $next, $user );
		if ( $locked ) {
			$wpdb->query( 'COMMIT' ); }
		return array(
			'status'  => $next,
			'version' => $version + 1,
		);
	}
}
