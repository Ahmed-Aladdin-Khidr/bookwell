<?php
/** Public crawler guidance; authentication and private headers remain authoritative.
 *
 * @package BookwellMarketing
 */

namespace Bookwell\Marketing;

defined( 'ABSPATH' ) || defined( 'BOOKWELL_TESTS' ) || exit;
/** Add discovery guidance only after public indexing is enabled. */
final class CrawlerRobots {
	/**
	 * Preserve WordPress indexing holds and keep private route families excluded.
	 *
	 * @param string $output Core robots output.
	 * @param bool   $is_public WordPress indexing setting.
	 * @return string Public discovery guidance or unchanged output.
	 */
	public static function extend( string $output, bool $is_public ): string {
		$marker = '# Bookwell public discovery';
		if ( ! $is_public || false !== strpos( $output, $marker ) ) {
			return $output; }
		$output .= "\n" . $marker . "\n";
		foreach ( array( 'OAI-SearchBot', 'ChatGPT-User' ) as $agent ) {
			$output .= 'User-agent: ' . $agent . "\nAllow: /\n";
			foreach ( array( '/app/', '/ar/app/', '/wp-admin/', '/wp-json/', '/api/', '/v1/', '/wp-login.php' ) as $private ) {
				$output .= 'Disallow: ' . $private . "\n";
			}
			$output .= "\n";
		}
		return $output;
	}
}
