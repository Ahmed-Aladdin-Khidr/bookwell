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
/** Explicit clinic application endpoints. */
final class Api {
	/** Register a small explicit API surface, with no WordPress-admin delegation.
	 */
	public static function routes(): void {
		$routes = array(
			'/bootstrap'                         => array( 'GET', 'bootstrap', true ),
			'/public/(?P<slug>[a-z0-9-]+)'       => array( 'GET', 'public_clinic', true ),
			'/session'                           => array( 'POST', 'session', false ),
			'/me'                                => array( 'GET,PATCH,DELETE', 'account', false ),
			'/clinics'                           => array( 'GET,POST', 'clinics', false ),
			'/join/(?P<slug>[a-z0-9-]+)'         => array( 'POST', 'join', false ),
			'/invite/accept'                     => array( 'POST', 'accept_invite', false ),
			'/clinics/(?P<clinic>\d+)/dashboard' => array( 'GET', 'dashboard', false ),
			'/clinics/(?P<clinic>\d+)/settings'  => array( 'POST', 'settings', false ),
			'/clinics/(?P<clinic>\d+)/invites'   => array( 'POST', 'invite', false ),
		);
		foreach ( $routes as $route => list( $methods, $method, $public ) ) {
			register_rest_route(
				'bookwell-clinic/v1',
				$route,
				array(
					'methods'             => $methods,
					'callback'            => array( self::class, $method ),
					'permission_callback' => $public ? '__return_true' : array( Auth::class, 'permission' ),
				)
			);
		}
	}
	/** Uniform errors without SQL, token or identity details.
	 *
	 * @param string $code Error code.
	 * @param int    $status HTTP response status.
	 */
	public static function error( string $code, int $status = 400 ): \WP_Error {
		return new \WP_Error( $code, $code, array( 'status' => $status ) ); }
	/** Server-verified user ID.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function user( \WP_REST_Request $r ): int {
		return (int) Auth::user( $r )['id']; }
	/** Path identifiers cannot be overridden by JSON/query parameters.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 * @param string           $name Controlled field or table name.
	 */
	public static function id( \WP_REST_Request $r, string $name = 'clinic' ): int {
		return (int) ( $r->get_url_params()[ $name ] ?? 0 ); }
	/** Resolve membership for every tenant operation.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function member( \WP_REST_Request $r ): ?array {
		return Store::membership( self::id( $r ), self::user( $r ) ); }
	/** Fetch only a tenant-owned appointment.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function appointment( \WP_REST_Request $r ): ?array {
		global $wpdb;
		$table  = Store::table( 'appointments' );
		$record = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id=%d AND clinic_id=%d", self::id( $r, 'appointment' ), self::id( $r ) ), ARRAY_A );
		return $record ? $record : null;
	}
	/** Public, nonsecret Firebase SDK settings.
	 */
	public static function bootstrap(): array {
		return array(
			'firebase'    => Auth::config(),
			'version'     => '0.1.0',
			'patientData' => 'private-clinic-records',
		); }
	/** Explicit, verified account creation; no implicit marketing/contact submission.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function session( \WP_REST_Request $r ): array {
		return self::account( $r ); }
	/** Account data or explicit deletion; workspace owners cannot orphan colleagues.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function account( \WP_REST_Request $r ) {
		global $wpdb;
		$user    = self::user( $r );
		$members = Store::table( 'members' );
		$clinics = Store::table( 'clinics' );
		if ( 'PATCH' === $r->get_method() ) {
			$data     = $r->get_json_params();
			$name     = sanitize_text_field( $data['name'] ?? '' );
			$phone    = $data['phone'] ?? '';
			$language = $data['language'] ?? 'en';
			if ( '' === trim( $name ) || mb_strlen( $name ) > 100 || ! is_string( $phone ) || ! preg_match( '/^[0-9+() .-]{0,30}$/', $phone ) || ! in_array( $language, array( 'en', 'ar' ), true ) ) {
				return self::error( 'invalid_profile' ); }
			$saved = $wpdb->update(
				Store::table( 'users' ),
				array(
					'name'     => $name,
					'phone'    => $phone,
					'language' => $language,
				),
				array( 'id' => $user ),
				array( '%s', '%s', '%s' ),
				array( '%d' )
			);
			return false === $saved ? self::error( 'save_failed', 503 ) : array( 'saved' => true );
		}
		if ( 'DELETE' === $r->get_method() ) {
			$data     = $r->get_json_params() ?? array();
			$identity = Auth::user( $r );
			$pending  = 'bw_delete_pending_' . $identity['firebase_uid'];
			if ( true === ( $data['cancel'] ?? false ) ) {
				delete_transient( $pending );
				return array( 'cancelled' => true ); }
			$users = Store::table( 'users' );
			$wpdb->query( 'START TRANSACTION' );
			if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$users} WHERE id=%d FOR UPDATE", $user ) ) ) {
				$wpdb->query( 'ROLLBACK' );
				return self::error( 'not_found', 404 ); }
			if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$members} WHERE user_id=%d AND is_owner=1 LIMIT 1", $user ) ) ) {
				$wpdb->query( 'ROLLBACK' );
				return self::error( 'delete_workspace_first', 409 ); }
			if ( true === ( $data['prepare'] ?? false ) ) {
				if ( ! set_transient( $pending, 1, 10 * MINUTE_IN_SECONDS ) && ! get_transient( $pending ) ) {
					$wpdb->query( 'ROLLBACK' );
					return self::error( 'save_failed', 503 ); }
				$wpdb->query( 'COMMIT' );
				return array( 'ready' => true ); }
			if ( true !== ( $data['confirm'] ?? false ) || ! get_transient( $pending ) ) {
				$wpdb->query( 'ROLLBACK' );
				return self::error( 'deletion_not_prepared', 409 ); }
			$appointments = Store::table( 'appointments' );
			$signals      = Store::table( 'signals' );
			$ok           = false !== $wpdb->query( $wpdb->prepare( "DELETE s FROM {$signals} s JOIN {$appointments} a ON a.id=s.appointment_id WHERE a.patient_id=%d OR a.dentist_id=%d", $user, $user ) );
			$ok           = ( false !== $wpdb->query( $wpdb->prepare( "UPDATE {$appointments} SET status='cancelled',version=version+1,call_epoch='' WHERE dentist_id=%d AND status NOT IN ('completed','cancelled')", $user ) ) ) && $ok;
			foreach ( array( array( $appointments, 'patient_id' ), array( $members, 'user_id' ), array( $users, 'id' ) ) as $removal ) {
				$ok = ( false !== $wpdb->delete( $removal[0], array( $removal[1] => $user ), array( '%d' ) ) ) && $ok; }
			if ( ! $ok ) {
				$wpdb->query( 'ROLLBACK' );
				return self::error( 'save_failed', 503 ); }
			if ( ! set_transient( 'bw_deleted_' . $identity['firebase_uid'], 1, HOUR_IN_SECONDS ) && ! get_transient( 'bw_deleted_' . $identity['firebase_uid'] ) ) {
				$wpdb->query( 'ROLLBACK' );
				return self::error( 'save_failed', 503 ); }
			delete_transient( $pending );
			$wpdb->query( 'COMMIT' );
			return array( 'deleted' => true );
		}
		$rows     = $wpdb->get_results( $wpdb->prepare( "SELECT m.clinic_id,m.role,m.is_owner,c.name,c.slug,c.timezone,c.sample FROM {$members} m JOIN {$clinics} c ON c.id=m.clinic_id WHERE m.user_id=%d ORDER BY c.name", $user ), ARRAY_A );
		$identity = Auth::user( $r );
		return array(
			'user'    => array(
				'id'       => $user,
				'name'     => $identity['name'],
				'email'    => $identity['email'],
				'phone'    => $identity['phone'] ?? '',
				'language' => $identity['language'] ?? 'en',
			),
			'clinics' => $rows,
		);
	}
	/** Create a free real clinic workspace; demo workspaces require explicit separation.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function clinics( \WP_REST_Request $r ) {
		if ( 'GET' === $r->get_method() ) {
			return self::account( $r ); }
		global $wpdb;
		$data       = $r->get_json_params();
		$user       = self::user( $r );
		$name       = sanitize_text_field( $data['name'] ?? '' );
		$timezone   = $data['timezone'] ?? 'UTC';
		$request_id = $data['request_id'] ?? '';
		if ( ! is_string( $request_id ) || ! preg_match( '/^[a-zA-Z0-9_-]{16,64}$/', $request_id ) ) {
			return self::error( 'invalid_request' ); }
		if ( strlen( $name ) < 2 || mb_strlen( $name ) > 100 || ! in_array( $timezone, \DateTimeZone::listIdentifiers(), true ) ) {
			return self::error( 'invalid_clinic' ); }
		$members = Store::table( 'members' );
		$base    = sanitize_title( $name );
		$base    = preg_match( '/^[a-z0-9-]+$/', $base ) ? $base : 'clinic';
		$slug    = substr( $base, 0, 60 ) . '-' . strtolower( wp_generate_password( 7, false, false ) );
		$wpdb->query( 'START TRANSACTION' );
		$users   = Store::table( 'users' );
		$clinics = Store::table( 'clinics' );
		if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$users} WHERE id=%d FOR UPDATE", $user ) ) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'not_allowed', 403 ); }
		if ( get_transient( 'bw_delete_pending_' . Auth::user( $r )['firebase_uid'] ) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'deletion_pending', 409 ); }
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT c.id,c.slug,c.name,c.timezone FROM {$clinics} c JOIN {$members} m ON m.clinic_id=c.id WHERE m.user_id=%d AND m.is_owner=1 AND c.creation_key=%s", $user, $request_id ), ARRAY_A );
		if ( $existing ) {
			$wpdb->query( 'ROLLBACK' );
			if ( $existing['name'] !== $name || $existing['timezone'] !== $timezone ) {
				return self::error( 'request_conflict', 409 );
			} return array(
				'clinic_id' => (int) $existing['id'],
				'slug'      => $existing['slug'],
				'replayed'  => true,
			); }
		if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$members} WHERE user_id=%d AND is_owner=1", $user ) ) >= 3 ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'workspace_limit', 429 ); }

		if ( false === $wpdb->insert(
			Store::table( 'clinics' ),
			array(
				'name'         => $name,
				'slug'         => $slug,
				'timezone'     => $timezone,
				'creation_key' => $request_id,
				'sample'       => 0,
				'created_at'   => time(),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%d' )
		) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'save_failed', 503 ); }
		$id = (int) $wpdb->insert_id;
		if ( false === $wpdb->insert(
			$members,
			array(
				'clinic_id' => $id,
				'user_id'   => $user,
				'role'      => 'dentist',
				'is_owner'  => 1,
			),
			array( '%d', '%d', '%s', '%d' )
		) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'save_failed', 503 ); }
		$wpdb->query( 'COMMIT' );
		return new \WP_REST_Response(
			array(
				'clinic_id' => $id,
				'slug'      => $slug,
			),
			201
		);
	}
	/** Patient self-join never accepts a staff role from a client.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function join( \WP_REST_Request $r ) {
		global $wpdb;
		$clinics = Store::table( 'clinics' );
		$id      = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$clinics} WHERE slug=%s", $r->get_url_params()['slug'] ) );
		if ( ! $id ) {
			return self::error( 'clinic_not_found', 404 ); }
		$user = self::user( $r );
		if ( ! Store::membership( $id, $user ) ) {
			$wpdb->insert(
				Store::table( 'members' ),
				array(
					'clinic_id' => $id,
					'user_id'   => $user,
					'role'      => 'patient',
					'is_owner'  => 0,
				),
				array( '%d', '%d', '%s', '%d' )
			); }
		return array( 'clinic_id' => $id );
	}
	/** Public queue contains only random tickets and counts, no patient identity.
	 *
	 * @param int $clinic Clinic identifier.
	 */
	private static function queue( int $clinic ): array {
		global $wpdb;
		$table = Store::table( 'appointments' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT ticket,status FROM {$table} WHERE clinic_id=%d AND status IN ('arrival_requested','checked_in','waiting_room','in_consultation') AND starts_at>%d ORDER BY starts_at,id LIMIT 100", $clinic, time() - DAY_IN_SECONDS ), ARRAY_A );
	}
	/** Public workspace information; dentist aliases avoid publishing Google profile names.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function public_clinic( \WP_REST_Request $r ) {
		global $wpdb;
		$table   = Store::table( 'clinics' );
		$members = Store::table( 'members' );
		$clinic  = $wpdb->get_row( $wpdb->prepare( "SELECT id,name,slug,timezone,sample FROM {$table} WHERE slug=%s", $r->get_url_params()['slug'] ), ARRAY_A );
		if ( ! $clinic ) {
			return self::error( 'clinic_not_found', 404 ); }
		$dentists = $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$members} WHERE clinic_id=%d AND role='dentist' ORDER BY id", $clinic['id'] ) );
		return array(
			'clinic'   => $clinic,
			'dentists' => array_map( 'intval', $dentists ),
			'queue'    => self::queue( (int) $clinic['id'] ),
		);
	}
	/** Private dashboard uses the authenticated role and never accepts a role selector.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function dashboard( \WP_REST_Request $r ) {
		$member = self::member( $r );
		if ( ! $member ) {
			return self::error( 'not_allowed', 403 ); }
		Store::cleanup();
		global $wpdb;
		$appointments = Store::table( 'appointments' );
		$users        = Store::table( 'users' );
		$members      = Store::table( 'members' );
		$clinics      = Store::table( 'clinics' );
		$where        = '';
		$params       = array( self::id( $r ) );
		if ( 'patient' === $member['role'] ) {
			$where    = ' AND a.patient_id=%d';
			$params[] = self::user( $r ); } elseif ( 'dentist' === $member['role'] && ! (int) $member['is_owner'] ) {
			$where    = ' AND a.dentist_id=%d';
			$params[] = self::user( $r ); }
			$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT a.id,a.patient_id,a.dentist_id,a.starts_at,a.ends_at,a.mode,a.status,a.ticket,a.version,p.name patient_name FROM {$appointments} a JOIN {$users} p ON p.id=a.patient_id WHERE a.clinic_id=%d {$where} ORDER BY a.starts_at DESC,a.id DESC LIMIT 100", ...$params ), ARRAY_A );
			$staff = $wpdb->get_results( $wpdb->prepare( "SELECT m.user_id,m.role,u.name FROM {$members} m JOIN {$users} u ON u.id=m.user_id WHERE m.clinic_id=%d AND m.role IN ('dentist','receptionist') ORDER BY m.id", self::id( $r ) ), ARRAY_A );
			if ( 'patient' === $member['role'] ) {
				foreach ( $staff as &$person ) {
					if ( 'dentist' !== $person['role'] ) {
						$person['name'] = ''; }
				} unset( $person ); }
			$clinic = $wpdb->get_row( $wpdb->prepare( "SELECT id,name,slug,timezone,sample FROM {$clinics} WHERE id=%d", self::id( $r ) ), ARRAY_A );
			return array(
				'membership'   => array(
					'role'     => $member['role'],
					'is_owner' => (bool) $member['is_owner'],
				),
				'clinic'       => $clinic,
				'appointments' => $rows,
				'staff'        => $staff,
				'queue'        => self::queue( self::id( $r ) ),
				'server_time'  => time(),
			);
	}
	/** Owner-only workspace settings and explicit workspace deletion.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function settings( \WP_REST_Request $r ) {
		$member = self::member( $r );
		if ( ! $member || ! (int) $member['is_owner'] ) {
			return self::error( 'not_allowed', 403 ); }
		global $wpdb;
		$data   = $r->get_json_params();
		$clinic = self::id( $r );
		if ( true === ( $data['delete_workspace'] ?? false ) ) {
			$appointments = Store::table( 'appointments' );
			$signals      = Store::table( 'signals' );
			$wpdb->query( 'START TRANSACTION' );
			$clinic_table = Store::table( 'clinics' );
			if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$clinic_table} WHERE id=%d FOR UPDATE", $clinic ) ) ) {
				$wpdb->query( 'ROLLBACK' );
				return self::error( 'clinic_not_found', 404 );
			}
			$wpdb->query( $wpdb->prepare( "DELETE s FROM {$signals} s JOIN {$appointments} a ON a.id=s.appointment_id WHERE a.clinic_id=%d", $clinic ) );
			foreach ( array( 'appointments', 'events', 'invites', 'members' ) as $table ) {
				$wpdb->delete( Store::table( $table ), array( 'clinic_id' => $clinic ), array( '%d' ) ); }
			$wpdb->delete( Store::table( 'clinics' ), array( 'id' => $clinic ), array( '%d' ) );
			$wpdb->query( 'COMMIT' );
			return array( 'deleted' => true );
		}
		$timezone = $data['timezone'] ?? '';
		$name     = sanitize_text_field( $data['name'] ?? '' );
		if ( '' === trim( $name ) || mb_strlen( $name ) > 100 || ! in_array( $timezone, \DateTimeZone::listIdentifiers(), true ) ) {
			return self::error( 'invalid_timezone' ); }
		$wpdb->update(
			Store::table( 'clinics' ),
			array(
				'name'     => $name,
				'timezone' => $timezone,
			),
			array( 'id' => $clinic ),
			array( '%s', '%s' ),
			array( '%d' )
		);
		return array( 'saved' => true );
	}
	/** Staff roles can only be issued by a workspace owner, bound to an email and expiry.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function invite( \WP_REST_Request $r ) {
		$member = self::member( $r );
		if ( ! $member || ! (int) $member['is_owner'] ) {
			return self::error( 'not_allowed', 403 ); }
		$data        = $r->get_json_params();
		$email_input = $data['email'] ?? '';
		$email       = is_string( $email_input ) ? strtolower( sanitize_email( $email_input ) ) : '';
		$role        = $data['role'] ?? '';
		if ( ! is_email( $email ) || ! in_array( $role, array( 'dentist', 'receptionist' ), true ) ) {
			return self::error( 'invalid_invitation' ); }
		$token = bin2hex( random_bytes( 32 ) );
		global $wpdb;
		$ok = $wpdb->insert(
			Store::table( 'invites' ),
			array(
				'clinic_id'  => self::id( $r ),
				'email'      => $email,
				'role'       => $role,
				'token_hash' => hash( 'sha256', $token ),
				'expires_at' => time() + DAY_IN_SECONDS,
				'claimed_at' => 0,
			),
			array( '%d', '%s', '%s', '%s', '%d', '%d' )
		);
		return false === $ok ? self::error( 'save_failed', 503 ) : array(
			'token'      => $token,
			'expires_in' => DAY_IN_SECONDS,
		);
	}
	/** One-time staff invitation redemption against the verified account email.
	 *
	 * @param \WP_REST_Request $r Authenticated REST request.
	 */
	public static function accept_invite( \WP_REST_Request $r ) {
		$data = $r->get_json_params();
		if ( ! is_string( $data['token'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/', $data['token'] ) ) {
			return self::error( 'invalid_invitation' ); }
		global $wpdb;
		$table   = Store::table( 'invites' );
		$members = Store::table( 'members' );
		$user    = Auth::user( $r );
		$wpdb->query( 'START TRANSACTION' );
		$invite = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE token_hash=%s AND email=%s AND claimed_at=0 AND expires_at>%d FOR UPDATE", hash( 'sha256', $data['token'] ), $user['email'], time() ), ARRAY_A );
		if ( ! $invite || Store::membership( (int) $invite['clinic_id'], (int) $user['id'] ) ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'invalid_invitation', 403 ); }
		$ok = $wpdb->insert(
			$members,
			array(
				'clinic_id' => $invite['clinic_id'],
				'user_id'   => $user['id'],
				'role'      => $invite['role'],
				'is_owner'  => 0,
			),
			array( '%d', '%d', '%s', '%d' )
		);
		if ( false === $ok ) {
			$wpdb->query( 'ROLLBACK' );
			return self::error( 'save_failed', 503 ); }
		$wpdb->update( $table, array( 'claimed_at' => time() ), array( 'id' => $invite['id'] ), array( '%d' ), array( '%d' ) );
		$wpdb->query( 'COMMIT' );
		return array( 'clinic_id' => (int) $invite['clinic_id'] );
	}
}
