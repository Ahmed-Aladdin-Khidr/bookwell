<?php
/**
 * Firebase identity verification. Clinic permissions are stored separately.
 *
 * @package BookwellClinic
 */

namespace Bookwell\Clinic;

defined( 'ABSPATH' ) || defined( 'BOOKWELL_TESTS' ) || exit;

/**
 * Verify Google-issued Firebase ID tokens with pinned JWT verification.
 */
final class Identity {

	/**
	 * Verify signature and required Firebase claims against trusted Google keys.
	 *
	 * @param string $token        Firebase ID token, never a custom/access token.
	 * @param string $project      Configured Firebase project ID.
	 * @param array  $certificates Certificates fetched only from Google's fixed endpoint.
	 * @param int    $now          Server timestamp.
	 * @return array Verified minimal identity; no role claims are returned.
	 * @throws \UnexpectedValueException For invalid or unverified identities.
	 */
	public static function verify( string $token, string $project, array $certificates, int $now ): array {
		if ( '' === $project || strlen( $token ) > 8192 ) {
			throw new \UnexpectedValueException( 'Invalid identity.' );
		}
		$parts = explode( '.', $token );
		if ( 3 !== count( $parts ) ) {
			throw new \UnexpectedValueException( 'Invalid token.' );
		}
		$header = \Firebase\JWT\JWT::jsonDecode( \Firebase\JWT\JWT::urlsafeB64Decode( $parts[0] ) );
		if ( ! is_object( $header ) || 'RS256' !== ( $header->alg ?? '' ) || ! is_string( $header->kid ?? null ) || ! isset( $certificates[ $header->kid ] ) ) {
			throw new \UnexpectedValueException( 'Unknown signing key.' );
		}
		$previous_timestamp = \Firebase\JWT\JWT::$timestamp;
		$previous_leeway    = \Firebase\JWT\JWT::$leeway;
		try {
			\Firebase\JWT\JWT::$timestamp = $now;
			\Firebase\JWT\JWT::$leeway    = 0;
			$claims                       = \Firebase\JWT\JWT::decode( $token, new \Firebase\JWT\Key( $certificates[ $header->kid ], 'RS256' ) );
		} finally {
			\Firebase\JWT\JWT::$timestamp = $previous_timestamp;
			\Firebase\JWT\JWT::$leeway    = $previous_leeway;
		}
		$audience        = $claims->aud ?? null;
		$issuer          = $claims->iss ?? null;
		$expected_issuer = 'https://securetoken.google.com/' . $project;
		if ( $audience !== $project || $issuer !== $expected_issuer ) {
			throw new \UnexpectedValueException( 'Wrong identity issuer.' );
		}
		foreach ( array( 'exp', 'iat', 'auth_time' ) as $field ) {
			if ( ! isset( $claims->$field ) || ! is_int( $claims->$field ) || $claims->$field < 0 ) {
				throw new \UnexpectedValueException( 'Invalid token time.' );
			}
		}
		if ( $claims->exp <= $now || $claims->iat > $now || $claims->auth_time > $now || ! is_string( $claims->sub ?? null ) || '' === $claims->sub || strlen( $claims->sub ) > 128 ) {
			throw new \UnexpectedValueException( 'Invalid identity claims.' );
		}
		if ( true !== ( $claims->email_verified ?? false ) || ! in_array( $claims->firebase->sign_in_provider ?? null, array( 'google.com', 'password' ), true ) || ! is_string( $claims->email ?? null ) || ! filter_var( $claims->email, FILTER_VALIDATE_EMAIL ) ) {
			throw new \UnexpectedValueException( 'Verified account email required.' );
		}
		return array(
			'uid'   => $claims->sub,
			'email' => strtolower( $claims->email ),
			'name'  => is_string( $claims->name ?? null ) ? $claims->name : '',
		);
	}
}
