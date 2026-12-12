<?php
/**
 * Verified Firebase identities; permissions remain server-side clinic memberships.
 *
 * @package BookwellClinic
 */

namespace Bookwell\Clinic;

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- indexed custom account table.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table identifiers from Store.
/** Verified identity and server-owned account context. */
final class Auth {
	/** Public Firebase client configuration, never a service account/private key.
	 */
	public static function config(): array {
		$path = __DIR__ . '/firebase.json';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fixed local public configuration file.
		$config = is_readable( $path ) ? json_decode( file_get_contents( $path ), true ) : array();
		return is_array( $config ) ? array_intersect_key( $config, array_flip( array( 'projectId', 'apiKey', 'authDomain', 'appId', 'messagingSenderId', 'androidAppId', 'iosAppId', 'iosClientId', 'googleWebClientId', 'androidApiKey', 'iosApiKey' ) ) ) : array();
	}
	/** Fetch signing certificates from a fixed trusted Google URL and cache their advertised lifetime.
	 *
	 * @throws \RuntimeException If signing keys are unavailable.
	 */
	private static function certificates(): array {
		$cached = get_transient( 'bw_clinic_google_certs' );
		if ( is_array( $cached ) && $cached ) {
			return $cached; }
		$response = wp_remote_get(
			'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com',
			array(
				'timeout'     => 8,
				'redirection' => 0,
			)
		);
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			throw new \RuntimeException( 'Identity verification temporarily unavailable.' ); }
		$keys = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $keys ) || ! $keys ) {
			throw new \RuntimeException( 'Identity keys unavailable.' ); }
		foreach ( $keys as $key ) {
			if ( ! is_string( $key ) || ! str_contains( $key, 'BEGIN CERTIFICATE' ) ) {
				throw new \RuntimeException( 'Invalid identity keys.' ); }
		}
		preg_match( '/max-age=(\d+)/', (string) wp_remote_retrieve_header( $response, 'cache-control' ), $matches );
		set_transient( 'bw_clinic_google_certs', $keys, min( 86400, max( 60, (int) ( $matches[1] ?? 3600 ) ) ) );
		return $keys;
	}
	/** REST permission gate. Never trusts account/role/clinic identifiers from the client as identity.
	 *
	 * @param \WP_REST_Request $request REST request.
	 */
	public static function permission( \WP_REST_Request $request ) {
		$config = self::config();
		if ( empty( $config['projectId'] ) ) {
			return new \WP_Error( 'setup_pending', 'Google sign-in is being configured.', array( 'status' => 503 ) ); }
		$origin = $request->get_header( 'origin' );
		if ( $origin && untrailingslashit( $origin ) !== untrailingslashit( home_url() ) ) {
			return new \WP_Error( 'origin', 'Request origin is not allowed.', array( 'status' => 403 ) ); }
		$authorization = $request->get_header( 'authorization' );
		if ( strlen( $authorization ) > 8200 || ! preg_match( '/^Bearer ([A-Za-z0-9_.-]+)$/', $authorization, $match ) ) {
			return new \WP_Error( 'sign_in_required', 'Please sign in.', array( 'status' => 401 ) ); }
		try {
			$certificates = self::certificates(); } catch ( \RuntimeException $error ) {
			return new \WP_Error( 'identity_unavailable', 'Sign-in verification is temporarily unavailable.', array( 'status' => 503 ) ); }
			try {
				$identity = Identity::verify( $match[1], $config['projectId'], $certificates, time() ); } catch ( \Throwable $error ) {
						return new \WP_Error( 'sign_in_required', 'Please sign in again.', array( 'status' => 401 ) ); }
				global $wpdb;
				$table = Store::table( 'users' );
				$uid   = hash( 'sha256', $config['projectId'] . ':' . $identity['uid'] );
				if ( get_transient( 'bw_deleted_' . $uid ) ) {
					return new \WP_Error( 'account_deleted', 'This account was deleted.', array( 'status' => 401 ) ); }
				$user = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE firebase_uid=%s", $uid ), ARRAY_A );
				if ( ! $user && 'POST' === $request->get_method() && '/bookwell-clinic/v1/session' === $request->get_route() ) {
					$wpdb->insert(
						$table,
						array(
							'firebase_uid' => $uid,
							'email'        => $identity['email'],
							'name'         => mb_substr( sanitize_text_field( $identity['name'] ), 0, 100 ),
							'created_at'   => time(),
						),
						array( '%s', '%s', '%s', '%d' )
					);
					$user = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE firebase_uid=%s", $uid ), ARRAY_A );
				}
				if ( ! $user ) {
					return new \WP_Error( 'signup_required', 'Complete account setup to continue.', array( 'status' => 403 ) ); }
				if ( $user['email'] !== $identity['email'] ) {
					$wpdb->update( $table, array( 'email' => $identity['email'] ), array( 'id' => $user['id'] ), array( '%s' ), array( '%d' ) );
					$user['email'] = $identity['email'];
				}
				$attributes                  = $request->get_attributes();
				$attributes['bookwell_user'] = $user;
				$request->set_attributes( $attributes );
				return true;
	}
	/** The permission callback sets this server-only request attribute.
	 *
	 * @param \WP_REST_Request $request REST request.
	 */
	public static function user( \WP_REST_Request $request ): array {
		return $request->get_attributes()['bookwell_user']; }
}
