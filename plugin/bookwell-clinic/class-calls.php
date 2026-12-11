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
/** Calls feature endpoints. */
final class Calls {
	/** Register this feature API with verified bearer permissions. */
	public static function routes(): void {
		register_rest_route(
			'bookwell-clinic/v1',
			'/clinics/(?P<clinic>\d+)/requests',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'request' ),
				'permission_callback' => array( Auth::class, 'permission' ),
			)
		);
		register_rest_route(
			'bookwell-clinic/v1',
			'/clinics/(?P<clinic>\d+)/appointments/(?P<appointment>\d+)/signals',
			array(
				'methods'             => 'GET,POST',
				'callback'            => array( self::class, 'signals' ),
				'permission_callback' => array( Auth::class, 'permission' ),
			)
		);
	}
	/** Create a short-lived admission request; the appointment record remains retained.
	 *
	 * @param \WP_REST_Request $r Authenticated patient request.
	 */
	public static function request( \WP_REST_Request $r ) {
		$member = Api::member( $r );
		if ( ! $member || 'patient' !== $member['role'] ) {
			return Api::error( 'patient_required', 403 );}
		$data    = $r->get_json_params();
		$dentist = absint( $data['dentist_id'] ?? 0 );
		$key     = $data['request_id'] ?? '';
		if ( ! is_string( $key ) || ! preg_match( '/^[a-zA-Z0-9_-]{16,64}$/', $key ) ) {
			return Api::error( 'invalid_request' );}
		$doctor = Store::membership( Api::id( $r ), $dentist );
		if ( ! $doctor || 'dentist' !== $doctor['role'] ) {
			return Api::error( 'invalid_dentist' );}
		global $wpdb;
		$clinic  = Api::id( $r );
		$user    = Api::user( $r );
		$clinics = Store::table( 'clinics' );
		$table   = Store::table( 'appointments' );
		$wpdb->query( 'START TRANSACTION' );
		if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$clinics} WHERE id=%d FOR UPDATE", $clinic ) ) ) {
			$wpdb->query( 'ROLLBACK' );
			return Api::error( 'clinic_not_found', 404 );}
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT id,mode,dentist_id,status FROM {$table} WHERE clinic_id=%d AND patient_id=%d AND request_id=%s", $clinic, $user, $key ), ARRAY_A );
		if ( $existing ) {
			$wpdb->query( 'ROLLBACK' );
			if ( 'video' !== $existing['mode'] || (int) $existing['dentist_id'] !== $dentist ) {
				return Api::error( 'request_conflict', 409 );
			}return array(
				'id'       => (int) $existing['id'],
				'replayed' => true,
			);}
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE clinic_id=%d AND patient_id=%d AND status='requested' AND created_at>%d LIMIT 1", $clinic, $user, time() - 900 ) ) ) {
			$wpdb->query( 'ROLLBACK' );
			return Api::error( 'request_pending', 409 );}
		$ok = $wpdb->insert(
			$table,
			array(
				'clinic_id'  => $clinic,
				'patient_id' => $user,
				'dentist_id' => $dentist,
				'starts_at'  => time(),
				'ends_at'    => time() + 1800,
				'mode'       => 'video',
				'status'     => 'requested',
				'ticket'     => strtoupper( bin2hex( random_bytes( 4 ) ) ),
				'request_id' => $key,
				'version'    => 1,
				'call_epoch' => '',
				'created_at' => time(),
			)
		);
		if ( false === $ok ) {
			$wpdb->query( 'ROLLBACK' );
			return Api::error( 'save_failed', 503 );}
		$id = (int) $wpdb->insert_id;
		Store::event(
			array(
				'id'        => $id,
				'clinic_id' => $clinic,
			),
			'requested',
			$user
		);
		$wpdb->query( 'COMMIT' );
		return new \WP_REST_Response(
			array(
				'id'           => $id,
				'wait_seconds' => 900,
			),
			201
		);
	}
	/** Signalling is private to the assigned dentist/patient after doctor admission.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function signals( \WP_REST_Request $r ) {
		$member      = Api::member( $r );
		$appointment = Api::appointment( $r );
		$user        = Api::user( $r );
		if ( ! $member || ! $appointment || 'video' !== $appointment['mode'] || 'in_consultation' !== $appointment['status'] || ! $appointment['call_epoch'] || ! in_array( $user, array( (int) $appointment['patient_id'], (int) $appointment['dentist_id'] ), true ) ) {
			return Api::error( 'call_not_available', 403 ); }
		if ( time() > (int) $appointment['ends_at'] + 7200 ) {
			return Api::error( 'call_ended', 403 ); }
		global $wpdb;
		$table = Store::table( 'signals' );
		$epoch = $appointment['call_epoch'];
		if ( 'POST' === $r->get_method() ) {
			$data    = $r->get_json_params();
			$payload = $data['payload'] ?? null;
			if ( ( $data['epoch'] ?? '' ) !== $epoch || ! is_array( $payload ) || ! in_array( $payload['type'] ?? '', array( 'offer', 'answer', 'candidate', 'hangup' ), true ) || strlen( wp_json_encode( $payload ) ) > 20000 ) {
				return Api::error( 'invalid_signal' ); }
			$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE appointment_id=%d AND user_id=%d AND created_at>%d", $appointment['id'], $user, time() - 60 ) );
			if ( $count >= 120 ) {
				return Api::error( 'signal_limit', 429 ); }
			$ok = $wpdb->insert(
				$table,
				array(
					'appointment_id' => $appointment['id'],
					'user_id'        => $user,
					'epoch'          => $epoch,
					'payload'        => wp_json_encode( $payload ),
					'created_at'     => time(),
				)
			);
			return false === $ok ? Api::error( 'save_failed', 503 ) : array( 'sent' => true );
		}
		$after = absint( $r->get_param( 'after' ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id,payload FROM {$table} WHERE appointment_id=%d AND epoch=%s AND user_id<>%d AND id>%d AND created_at>%d ORDER BY id LIMIT 100", $appointment['id'], $epoch, $user, $after, time() - 1200 ), ARRAY_A );
		foreach ( $rows as &$row ) {
			$row['payload'] = json_decode( $row['payload'], true );
		} unset( $row );
		return array(
			'epoch'   => $epoch,
			'offerer' => $user === (int) $appointment['dentist_id'],
			'signals' => $rows,
		);
	}
}
