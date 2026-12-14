<?php
/**
 * Explicit private profile snapshot for the verified empty-clinical migration.
 *
 * @package BookwellClinic
 */

namespace Bookwell\Clinic;

defined( 'ABSPATH' ) || defined( 'BOOKWELL_TESTS' ) || exit;

/** Never silently omit clinical records or treat a snapshot as cutover approval. */
final class Profile_Snapshot {
	/** Render a nonce-protected explicit download, without displaying personal data. */
	public static function form(): void {
		echo '<hr><h2>' . esc_html__( 'Private profile snapshot', 'bookwell-clinic' ) . '</h2><p>' . esc_html__( 'This download contains personal profile data. Keep it private. It does not freeze clinic writes or approve migration.', 'bookwell-clinic' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bookwell_profile_snapshot">';
		wp_nonce_field( 'bookwell_profile_snapshot' );
		submit_button( __( 'Download private snapshot', 'bookwell-clinic' ), 'secondary' );
		echo '</form>';
		echo '<p>' . esc_html__( 'Final archive requires a paused clinic gate and no other database connections. It does not activate migration.', 'bookwell-clinic' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bookwell_frozen_profile_snapshot">';
		wp_nonce_field( 'bookwell_frozen_profile_snapshot' );
		submit_button( __( 'Download final private archive', 'bookwell-clinic' ), 'secondary' );
		echo '</form>';
	}
	/** Explicit separate action; ordinary snapshots never become frozen archives. */
	public static function download_frozen(): void {
		self::download( true );
	}

	/**
	 * WordPress administrator POST only; no public URL or server-side export file.
	 *
	 * @param bool $frozen Require the separate final-archive safeguards and nonce.
	 * @throws \RuntimeException Internally caught when encoding fails.
	 */
	public static function download( bool $frozen = false ): void {
		if ( ! current_user_can( 'manage_options' ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'bookwell-clinic' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $frozen ? 'bookwell_frozen_profile_snapshot' : 'bookwell_profile_snapshot' );
		global $wpdb;
		try {
			$tables = array();
			foreach ( array( 'users', 'clinics', 'members', 'appointments', 'events', 'signals', 'invites' ) as $name ) {
				$tables[ $name ] = Store::table( $name );
			}
			$schema   = (string) get_option( 'bw_clinic_schema', '' );
			$site     = rtrim( home_url(), '/' );
			$project  = (string) ( Auth::config()['projectId'] ?? '' );
			$snapshot = $frozen ? Frozen_Archive::capture( $wpdb, $wpdb->options, $tables, $schema, time(), $site, $project ) : self::capture( $wpdb, $tables, $schema, time(), $site, $project );
			$encoded  = wp_json_encode( $snapshot, JSON_HEX_TAG | JSON_HEX_AMP );
			if ( ! is_string( $encoded ) || strlen( $encoded ) > 2097152 ) {
				throw new \RuntimeException( 'snapshot_encoding_failed' );
			}
		} catch ( \RuntimeException $error ) {
			wp_die( esc_html__( 'Snapshot unavailable. No records have been changed.', 'bookwell-clinic' ), '', array( 'response' => 503 ) );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=UTF-8' );
		header( $frozen ? 'Content-Disposition: attachment; filename="bookwell-private-frozen-profiles.json"' : 'Content-Disposition: attachment; filename="bookwell-private-profiles.json"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoded attachment with application/json, nosniff and no-store; never HTML.
		echo $encoded;
		exit;
	}

	/**
	 * Capture only when all clinical tables are empty in one InnoDB snapshot.
	 *
	 * @param object $database WordPress database adapter.
	 * @param array  $tables Controlled source table identifiers.
	 * @param string $schema Known source schema.
	 * @param int    $now Snapshot timestamp, seconds since epoch.
	 * @param string $site Source site for import provenance.
	 * @param string $project Source Firebase project used by the identity hash.
	 * @return array Private versioned snapshot; contains personal data.
	 * @throws \RuntimeException For a failed, unsupported or incomplete snapshot.
	 */
	public static function capture( object $database, array $tables, string $schema, int $now, string $site, string $project ): array {
		if ( ! preg_match( '/^[a-z][a-z0-9-]{4,28}[a-z0-9]$/', $project ) ) {
			throw new \RuntimeException( 'snapshot_project_required' );
		}
		$started = false;
		try {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- next transaction only; no persisted settings.
			if ( false === $database->query( 'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ' ) ) {
				throw new \RuntimeException( 'snapshot_isolation_failed' );
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- explicitly read-only, consistent transaction; never committed.
			if ( false === $database->query( 'START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY' ) ) {
				throw new \RuntimeException( 'snapshot_start_failed' );
			}
			$started   = true;
			$inventory = Migration_Inventory::collect( $database, $tables, $schema );
			if ( $inventory['counts']['users'] > 500 || array_sum( $inventory['integrity'] ) > 0 ) {
				throw new \RuntimeException( 'snapshot_review_required' );
			}
			foreach ( $inventory['counts'] as $name => $count ) {
				if ( 'users' !== $name && 0 !== $count ) {
					throw new \RuntimeException( 'clinical_migration_required' );
				}
			}
			foreach ( $tables as $table ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- bound metadata lookup for controlled source tables.
				$engine = $database->get_var( $database->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $table ) );
				if ( 'INNODB' !== strtoupper( (string) $engine ) ) {
					throw new \RuntimeException( 'snapshot_engine_unsupported' );
				}
			}
			$users = $tables['users'];
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared -- identifier already validated by inventory; no request parameters, fixed field projection and bounded source count.
			$profiles = $database->get_results( "SELECT id,firebase_uid,email,name,phone,language,created_at FROM {$users} ORDER BY id ASC", ARRAY_A );
			if ( ! is_array( $profiles ) || count( $profiles ) !== $inventory['counts']['users'] ) {
				throw new \RuntimeException( 'snapshot_profile_read_failed' );
			}
			return array(
				'format'             => 1,
				'source'             => 'bookwell-wordpress-profiles',
				'source_site'        => $site,
				'source_schema'      => $schema,
				'firebase_project'   => $project,
				'identity_encoding'  => 'sha256-project-colon-uid',
				'created_at'         => $now,
				'read_only'          => true,
				'writes_frozen'      => false,
				'migration_accepted' => false,
				'counts'             => $inventory['counts'],
				'profiles'           => $profiles,
			);
		} finally {
			// A read-only snapshot is always rolled back; never commit or log its data.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- closes only this read-only transaction.
			if ( $started && false === $database->query( 'ROLLBACK' ) ) {
				throw new \RuntimeException( 'snapshot_close_failed' );
			}
		}
	}
}
