<?php
/**
 * Strict product-usage schema. Arbitrary text and account/clinical data are rejected.
 *
 * @package BookwellUsage
 */

namespace Bookwell\Usage;

defined( 'ABSPATH' ) || defined( 'BOOKWELL_TESTS' ) || exit;
/** Validate anonymous interaction records before storage. */
final class Policy {
	/** Whether optional analytics may proceed for explicit browser privacy signals.
	 *
	 * @param string $dnt Do Not Track header.
	 * @param string $gpc Global Privacy Control header.
	 * @return bool
	 */
	public static function tracking_allowed( string $dnt, string $gpc ): bool {
		return '1' !== trim( $dnt ) && '1' !== trim( $gpc );
	}

	/** Validate and return an allowlisted event, or fail without echoing its values.
	 *
	 * @param array $data Candidate usage event.
	 * @return array
	 * @throws \InvalidArgumentException For an unsupported field or value.
	 */
	public static function event( array $data ): array {
		$fields = array( 'id', 'session', 'event', 'screen', 'outcome', 'duration', 'platform', 'device', 'language', 'mode' );
		if ( array_diff( array_keys( $data ), $fields ) || array_diff( $fields, array_keys( $data ) ) ) {
			throw new \InvalidArgumentException( 'Invalid usage fields.' ); }
		foreach ( array( 'id', 'session' ) as $key ) {
			if ( ! is_string( $data[ $key ] ) || ! preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/', $data[ $key ] ) ) {
					throw new \InvalidArgumentException( 'Invalid usage identifier.' ); }
		}
		$options = array(
			'event'    => array( 'screen_view', 'action_attempt', 'action_success', 'action_failure', 'flow_abandon', 'load_complete', 'app_error', 'download', 'install', 'video_connection' ),
			'screen'   => array( 'marketing', 'signin', 'signup', 'verification', 'recovery', 'profile', 'clinic_setup', 'staff_invite', 'clinic', 'booking', 'queue', 'appointment', 'video', 'downloads' ),
			'outcome'  => array( 'none', 'success', 'cancelled', 'network', 'timeout', 'validation', 'permission', 'unavailable', 'conflict', 'verification_required', 'unknown' ),
			'platform' => array( 'web', 'android', 'ios' ),
			'device'   => array( 'mobile', 'tablet', 'desktop' ),
			'language' => array( 'en', 'ar' ),
			'mode'     => array( 'browser', 'pwa', 'native' ),
		);
		foreach ( $options as $key => $allowed ) {
			if ( ! is_string( $data[ $key ] ) || ! in_array( $data[ $key ], $allowed, true ) ) {
					throw new \InvalidArgumentException( 'Invalid usage value.' ); }
		}
		if ( ! is_int( $data['duration'] ) || $data['duration'] < 0 || $data['duration'] > 300000 ) {
			throw new \InvalidArgumentException( 'Invalid usage duration.' ); }
		return $data;
	}
}
