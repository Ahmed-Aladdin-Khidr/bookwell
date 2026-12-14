<?php
/**
 * Fail-closed evidence for the final private legacy profile archive.
 *
 * @package BookwellClinic
 */

namespace Bookwell\Clinic;

defined( 'ABSPATH' ) || defined( 'BOOKWELL_TESTS' ) || exit;

/** A paused gate and quiet database are prerequisites, never migration approval. */
final class Frozen_Archive {

	/**
	 * Observe the gate without a request-local WordPress option cache.
	 *
	 * @param object $database WordPress database adapter.
	 * @param string $options Controlled current-site options table.
	 * @return string Opaque marker used only for comparison and hashing.
	 * @throws \RuntimeException When the gate or quiet database cannot be proved.
	 */
	private static function guard( object $database, string $options ): string {
		if ( ! preg_match( '/^[A-Za-z0-9_]+options$/D', $options ) ) {
			throw new \RuntimeException( 'archive_options_identifier_invalid' );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- controlled identifier; bypass option caches for migration evidence.
		$marker = $database->get_var( $database->prepare( "SELECT option_value FROM {$options} WHERE option_name=%s", 'bw_clinic_cutover' ) );
		if ( ! is_string( $marker ) ) {
			throw new \RuntimeException( 'archive_gate_not_verified' );
		}
		// Count only this database's other connections, including idle sessions. Never expose SQL, users or other databases.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- uncached, aggregate-only migration observation.
		$connections = $database->get_var( 'SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE DB=DATABASE() AND ID<>CONNECTION_ID()' );
		if ( '0' !== (string) $connections || null === $connections || false === $connections ) {
			throw new \RuntimeException( 'archive_database_not_quiet' );
		}
		return $marker;
	}

	/**
	 * Capture the existing bounded InnoDB snapshot between fresh gate/drain checks.
	 *
	 * @param object $database WordPress database adapter.
	 * @param string $options Controlled options table.
	 * @param array  $tables Controlled clinic tables.
	 * @param string $schema Supported legacy schema.
	 * @param int    $now Capture timestamp.
	 * @param string $site Source URL.
	 * @param string $project Source Firebase project.
	 * @return array Private archive, not an import or activation decision.
	 * @throws \RuntimeException For an open/changed gate, other connections or unsafe snapshot.
	 */
	public static function capture( object $database, string $options, array $tables, string $schema, int $now, string $site, string $project ): array {
		$marker   = self::guard( $database, $options );
		$snapshot = Profile_Snapshot::capture( $database, $tables, $schema, $now, $site, $project );
		if ( ! hash_equals( $marker, self::guard( $database, $options ) ) ) {
			throw new \RuntimeException( 'archive_gate_changed' );
		}
		$snapshot['format']          = 2;
		$snapshot['source']          = 'bookwell-wordpress-frozen-profiles';
		$snapshot['writes_frozen']   = true;
		$snapshot['freeze_evidence'] = array(
			'gate_sha256'                       => hash( 'sha256', $marker ),
			'gate_checked_before_and_after'     => true,
			'other_database_connections_before' => 0,
			'other_database_connections_after'  => 0,
		);
		return $snapshot;
	}
}
