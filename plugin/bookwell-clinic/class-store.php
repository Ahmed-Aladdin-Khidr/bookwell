<?php
/**
 * Isolated clinic tables. No WordPress administrator roles or demo-booking PII reuse.
 *
 * @package BookwellClinic
 */

namespace Bookwell\Clinic;

defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- indexed custom live application tables, no page cache.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table identifiers come only from table().
/** Tenant-scoped application persistence. */
final class Store {
	/** Controlled table names.
	 *
	 * @param string $name Controlled field or table name.
	 * @throws \InvalidArgumentException For an unknown table name.
	 */
	public static function table( string $name ): string {
		global $wpdb;
		if ( ! in_array( $name, array( 'users', 'clinics', 'members', 'appointments', 'events', 'signals', 'invites' ), true ) ) {
			throw new \InvalidArgumentException( 'Unknown clinic table.' ); }
		return $wpdb->prefix . 'bw_clinic_' . $name;
	}
	/** Additive, versioned schema installation. Never alters existing Bookwell tables.
	 *
	 * @param bool $force Install for an isolated test prefix even when the schema version is current.
	 */
	public static function install( bool $force = false ): void {
		if ( false !== get_option( 'bw_clinic_cutover', false ) ) {
			return;
		}
		if ( ! $force && '3' === get_option( 'bw_clinic_schema' ) ) {
			return; }
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$collation   = $wpdb->get_charset_collate();
		$definitions = array(
			'users'        => "id bigint(20) unsigned NOT NULL AUTO_INCREMENT, firebase_uid varchar(128) NOT NULL, email varchar(200) NOT NULL, name varchar(100) NOT NULL, phone varchar(30) NOT NULL DEFAULT '', language varchar(5) NOT NULL DEFAULT 'en', created_at bigint(20) NOT NULL, UNIQUE KEY firebase_uid (firebase_uid)",
			'clinics'      => "id bigint(20) unsigned NOT NULL AUTO_INCREMENT, name varchar(100) NOT NULL, slug varchar(100) NOT NULL, timezone varchar(80) NOT NULL DEFAULT 'UTC', creation_key varchar(64) NOT NULL DEFAULT '', sample tinyint(1) NOT NULL DEFAULT 0, created_at bigint(20) NOT NULL, UNIQUE KEY slug (slug)",
			'members'      => 'id bigint(20) unsigned NOT NULL AUTO_INCREMENT, clinic_id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL, role varchar(20) NOT NULL, is_owner tinyint(1) NOT NULL DEFAULT 0, UNIQUE KEY membership (clinic_id,user_id)',
			'appointments' => "id bigint(20) unsigned NOT NULL AUTO_INCREMENT, clinic_id bigint(20) unsigned NOT NULL, patient_id bigint(20) unsigned NOT NULL, dentist_id bigint(20) unsigned NOT NULL, starts_at bigint(20) NOT NULL, ends_at bigint(20) NOT NULL, mode varchar(10) NOT NULL, status varchar(24) NOT NULL, ticket varchar(12) NOT NULL, request_id varchar(64) NOT NULL, version bigint(20) unsigned NOT NULL DEFAULT 1, call_epoch varchar(40) NOT NULL DEFAULT '', created_at bigint(20) NOT NULL, KEY calendar (clinic_id,dentist_id,starts_at), KEY patient (clinic_id,patient_id), UNIQUE KEY booking_request (clinic_id,patient_id,request_id)",
			'events'       => 'id bigint(20) unsigned NOT NULL AUTO_INCREMENT, clinic_id bigint(20) unsigned NOT NULL, appointment_id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL DEFAULT 0, kind varchar(40) NOT NULL, created_at bigint(20) NOT NULL, KEY clinic_cursor (clinic_id,id)',
			'signals'      => 'id bigint(20) unsigned NOT NULL AUTO_INCREMENT, appointment_id bigint(20) unsigned NOT NULL, user_id bigint(20) unsigned NOT NULL, epoch varchar(40) NOT NULL, payload text NOT NULL, created_at bigint(20) NOT NULL, KEY room_cursor (appointment_id,id)',
			'invites'      => 'id bigint(20) unsigned NOT NULL AUTO_INCREMENT, clinic_id bigint(20) unsigned NOT NULL, email varchar(200) NOT NULL, role varchar(20) NOT NULL, token_hash varchar(64) NOT NULL, expires_at bigint(20) NOT NULL, claimed_at bigint(20) NOT NULL DEFAULT 0, UNIQUE KEY token_hash (token_hash)',
		);
		foreach ( $definitions as $name => $columns ) {
			$table = self::table( $name );
			// dbDelta requires one field/index per line and two spaces before primary-key columns.
			$columns = str_replace( ', ', ",\n", $columns );
			dbDelta( "CREATE TABLE {$table} (\n{$columns},\nPRIMARY KEY  (id)\n) ENGINE=InnoDB {$collation};" );
		}
		foreach ( array_keys( $definitions ) as $name ) {
			$table = self::table( $name );
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
				return; }
		}
		if ( ! $force ) {
			update_option( 'bw_clinic_schema', '3', false ); }
	}
	/** Membership is always resolved from the authenticated user and the requested clinic.
	 *
	 * @param int $clinic Clinic identifier.
	 * @param int $user Verified app user identifier.
	 */
	public static function membership( int $clinic, int $user ): ?array {
		global $wpdb;
		$table  = self::table( 'members' );
		$record = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE clinic_id=%d AND user_id=%d", $clinic, $user ), ARRAY_A );
		return $record ? $record : null;
	}
	/** Persist a nonclinical notification for the private live dashboard.
	 *
	 * @param array  $appointment Tenant appointment record.
	 * @param string $kind Event kind.
	 * @param int    $user Verified app user identifier.
	 */
	public static function event( array $appointment, string $kind, int $user ): void {
		global $wpdb;
		$wpdb->insert(
			self::table( 'events' ),
			array(
				'clinic_id'      => (int) $appointment['clinic_id'],
				'appointment_id' => (int) $appointment['id'],
				'user_id'        => $user,
				'kind'           => $kind,
				'created_at'     => time(),
			),
			array( '%d', '%d', '%d', '%s', '%d' )
		);
	}
	/** Keep signalling ephemeral and sample appointments temporary; accounts are retained.
	 */
	public static function cleanup(): void {
		if ( false !== get_option( 'bw_clinic_cutover', false ) ) {
			return;
		}
		if ( get_transient( 'bw_clinic_cleanup' ) ) {
			return; }
		global $wpdb;
		$signals      = self::table( 'signals' );
		$appointments = self::table( 'appointments' );
		$clinics      = self::table( 'clinics' );
		$events       = self::table( 'events' );
		$invites      = self::table( 'invites' );
		$wpdb->query( $wpdb->prepare( "UPDATE {$appointments} SET status='cancelled',version=version+1 WHERE status='requested' AND created_at<%d", time() - 900 ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$signals} WHERE created_at<%d", time() - 1200 ) );
		$wpdb->query( $wpdb->prepare( "DELETE a FROM {$appointments} a JOIN {$clinics} c ON c.id=a.clinic_id WHERE c.sample=1 AND a.created_at<%d", time() - DAY_IN_SECONDS ) );
		$wpdb->query( "DELETE e FROM {$events} e LEFT JOIN {$appointments} a ON a.id=e.appointment_id WHERE a.id IS NULL" );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$invites} WHERE expires_at<%d", time() ) );
		set_transient( 'bw_clinic_cleanup', 1, 300 );
	}
}
