<?php
/**
 * Restrict public marketing setup to its separate site or an explicit QA origin.
 *
 * @package BookwellMarketing
 */

namespace Bookwell\Marketing;

defined( 'ABSPATH' ) || defined( 'BOOKWELL_TESTS' ) || exit;
/** Keep marketing migration away from the original studio. */
final class InstallationPolicy {
	/**
	 * Check the configured site URL, never an untrusted request Host header.
	 *
	 * @param string $url Configured home URL.
	 * @param bool   $qa Explicit isolated QA marker.
	 */
	public static function allows( string $url, bool $qa ): bool {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Pure URL policy also runs in isolated non-WordPress tests.
		$parts = parse_url( $url );
		if ( ! is_array( $parts ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) || ! in_array( $parts['path'] ?? '', array( '', '/' ), true ) ) {
			return false;
		}
		if ( 'https' === ( $parts['scheme'] ?? '' ) && 'bookwell.aladdinpop.com' === ( $parts['host'] ?? '' ) && ! isset( $parts['port'] ) ) {
			return true;
		}
		return $qa && 'http' === ( $parts['scheme'] ?? '' ) && in_array( $parts['host'] ?? '', array( '127.0.0.1', 'localhost' ), true ) && 9430 === ( $parts['port'] ?? null );
	}
}
