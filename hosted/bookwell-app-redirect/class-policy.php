<?php
/** Private application aliases for the independent React client.
 *
 * @package BookwellAppRedirect
 */

namespace Bookwell\AppRedirect;

defined( 'ABSPATH' ) || defined( 'BOOKWELL_TESTS' ) || exit;
/** Fixed origin and bounded paths; query values never cross the redirect. */
final class Policy {
	/**
	 * Return only an owned React target for a recognized legacy app path.
	 *
	 * @param string $home Configured WordPress home URL.
	 * @param string $uri Request URI; query values are discarded.
	 * @param bool   $qa Explicit isolated local fixture marker.
	 * @return string|null Fixed-origin destination or no redirect.
	 */
	public static function target( string $home, string $uri, bool $qa = false ): ?string {
	 // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Pure policy also runs outside WordPress.
		$origin = parse_url( $home );
		if ( ! is_array( $origin ) || isset( $origin['user'] ) || isset( $origin['pass'] ) || isset( $origin['query'] ) || isset( $origin['fragment'] ) || ! in_array( $origin['path'] ?? '', array( '', '/' ), true ) ) {
			return null; }
		$host       = $origin['host'] ?? '';
		$production = 'https' === ( $origin['scheme'] ?? '' ) && in_array( $host, array( 'booking.aladdinpop.com', 'bookwell.aladdinpop.com' ), true ) && ! isset( $origin['port'] );
		$local      = $qa && 'http' === ( $origin['scheme'] ?? '' ) && in_array( $host, array( '127.0.0.1', 'localhost' ), true ) && 9430 === ( $origin['port'] ?? null );
		if ( ! $production && ! $local ) {
			return null; }
	 // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Pure policy.
		$path = parse_url( $uri, PHP_URL_PATH );
		if ( ! is_string( $path ) || strlen( $path ) > 400 || ! preg_match( '#^/(app(?:/ar)?|ar/app)(/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]*)?$#D', $path, $matches ) ) {
			return null; }
		$arabic = in_array( $matches[1], array( 'app/ar', 'ar/app' ), true );
		$suffix = $matches[2] ?? '/';
		return 'https://app.bookwell.aladdinpop.com' . ( $arabic ? '/ar/app' : '/app' ) . ( '/' === $suffix ? '/' : rtrim( $suffix, '/' ) . '/' );
	}
}
