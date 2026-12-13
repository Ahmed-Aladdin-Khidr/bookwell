<?php
/**
 * Administrator-only, read-only migration preflight. No record exports.
 *
 * @package BookwellClinic
 */

namespace Bookwell\Clinic;

defined( 'ABSPATH' ) || defined( 'BOOKWELL_TESTS' ) || exit;

/** Aggregate source integrity without names, contacts, identity IDs or signalling. */
final class Migration_Inventory {
	/** Add the core capability-protected Tools page. */
	public static function menu(): void {
		add_management_page( __( 'Migration inventory', 'bookwell-clinic' ), 'Bookwell', 'manage_options', 'bookwell-migration-inventory', array( self::class, 'render' ) );
	}

	/** Render for WordPress administrators only; never runs application cleanup. */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'bookwell-clinic' ), '', array( 'response' => 403 ) );
		}
		nocache_headers();
		echo '<div class="wrap"><h1>' . esc_html__( 'Migration inventory', 'bookwell-clinic' ) . '</h1><p>' . esc_html__( 'Read-only counts and integrity checks. No personal records are exported or changed.', 'bookwell-clinic' ) . '</p>';
		global $wpdb;
		try {
			$tables = array();
			foreach ( array( 'users', 'clinics', 'members', 'appointments', 'events', 'signals', 'invites' ) as $name ) {
				$tables[ $name ] = Store::table( $name );
			}
			$report = self::collect( $wpdb, $tables, (string) get_option( 'bw_clinic_schema', '' ) );
			echo '<pre id="bookwell-migration-inventory">' . esc_html( wp_json_encode( $report, JSON_PRETTY_PRINT ) ) . '</pre>';
		} catch ( \RuntimeException $error ) {
			echo '<p role="alert">' . esc_html__( 'Inventory unavailable. No records have been changed.', 'bookwell-clinic' ) . '</p>';
		}
		Profile_Snapshot::form();
		echo '</div>';
	}

	/**
	 * Build a bounded numeric report using controlled identifiers and SELECT only.
	 *
	 * @param object $database WordPress database adapter.
	 * @param array  $tables Controlled application table identifiers.
	 * @param string $schema Recorded source schema.
	 * @return array Aggregate migration preflight.
	 * @throws \RuntimeException For missing/unsupported schemas or query failure.
	 */
	public static function collect( object $database, array $tables, string $schema ): array {
		if ( '3' !== $schema || array_keys( $tables ) !== array( 'users', 'clinics', 'members', 'appointments', 'events', 'signals', 'invites' ) ) {
			throw new \RuntimeException( 'unsupported_source_schema' );
		}
		$counts = array();
		foreach ( $tables as $name => $table ) {
			if ( ! preg_match( '/^[A-Za-z0-9_]+bw_clinic_' . $name . '$/D', $table ) ) {
				throw new \RuntimeException( 'invalid_source_identifier' );
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- read-only, uncached migration inventory.
			$exists = $database->get_var( $database->prepare( 'SHOW TABLES LIKE %s', $database->esc_like( $table ) ) );
			if ( $exists !== $table ) {
				throw new \RuntimeException( 'source_table_missing' );
			}
			$counts[ $name ] = self::count( $database, "SELECT COUNT(*) FROM {$table}" );
		}
		$users        = $tables['users'];
		$clinics      = $tables['clinics'];
		$members      = $tables['members'];
		$appointments = $tables['appointments'];
		$integrity    = array(
			'empty_identity'        => self::count( $database, "SELECT COUNT(*) FROM {$users} WHERE firebase_uid=''" ),
			'orphan_memberships'    => self::count( $database, "SELECT COUNT(*) FROM {$members} m LEFT JOIN {$users} u ON u.id=m.user_id LEFT JOIN {$clinics} c ON c.id=m.clinic_id WHERE u.id IS NULL OR c.id IS NULL" ),
			'clinics_without_owner' => self::count( $database, "SELECT COUNT(*) FROM {$clinics} c WHERE NOT EXISTS (SELECT 1 FROM {$members} m WHERE m.clinic_id=c.id AND m.is_owner=1)" ),
			'orphan_appointments'   => self::count( $database, "SELECT COUNT(*) FROM {$appointments} a LEFT JOIN {$users} p ON p.id=a.patient_id LEFT JOIN {$users} d ON d.id=a.dentist_id LEFT JOIN {$clinics} c ON c.id=a.clinic_id WHERE p.id IS NULL OR d.id IS NULL OR c.id IS NULL" ),
			'invalid_intervals'     => self::count( $database, "SELECT COUNT(*) FROM {$appointments} WHERE starts_at<=0 OR ends_at<=starts_at" ),
		);
		return array(
			'format'                    => 1,
			'source_schema'             => $schema,
			'read_only'                 => true,
			'counts'                    => $counts,
			'integrity'                 => $integrity,
			'sample_clinics'            => self::count( $database, "SELECT COUNT(*) FROM {$clinics} WHERE sample=1" ),
			'exported_personal_records' => false,
			'migration_accepted'        => false,
		);
	}

	/**
	 * Fail closed: a failed COUNT must never become a misleading zero.
	 *
	 * @param object $database WordPress database adapter.
	 * @param string $sql Controlled aggregate SELECT.
	 * @return int Nonnegative row count.
	 * @throws \RuntimeException For a database failure.
	 */
	private static function count( object $database, string $sql ): int {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared -- controlled table names, no request values; numeric aggregate only.
		$value = $database->get_var( $sql );
		if ( null === $value || ! ctype_digit( (string) $value ) ) {
			throw new \RuntimeException( 'source_count_failed' );
		}
		return (int) $value;
	}
}
