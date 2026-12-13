<?php
use Bookwell\Clinic\Profile_Snapshot;
use PHPUnit\Framework\TestCase;
if ( ! defined( 'ARRAY_A' ) ) { define( 'ARRAY_A', 'ARRAY_A' ); }
require_once __DIR__ . '/../plugin/bookwell-clinic/class-migration-inventory.php';
require_once __DIR__ . '/../plugin/bookwell-clinic/class-profile-snapshot.php';

final class SnapshotDatabase {
 public array $commands = array();
 public int $users = 1;
 public int $clinical = 0;
 public string $engine = 'InnoDB';
 public ?array $profiles = array( array( 'id' => '1', 'firebase_uid' => 'synthetic-uid', 'email' => 'qa@example.invalid', 'name' => 'QA', 'phone' => '', 'language' => 'en', 'created_at' => '1' ) );
 public string $fail = '';
 public function query( string $sql ) { $this->commands[] = $sql; return $sql === $this->fail ? false : 0; }
 public function prepare( string $sql, string $value ): string { return str_replace( '%s', "'{$value}'", $sql ); }
 public function esc_like( string $value ): string { return $value; }
 public function get_var( string $sql ) {
  if ( preg_match( "/^SHOW TABLES LIKE '([a-z_]+)'$/", $sql, $match ) ) { return $match[1]; }
  if ( str_starts_with( $sql, 'SELECT ENGINE' ) ) { return $this->engine; }
  if ( str_contains( $sql, ' WHERE ' ) || str_contains( $sql, ' LEFT JOIN ' ) ) { return '0'; }
  if ( str_starts_with( $sql, 'SELECT COUNT(*) FROM ' ) ) { return str_ends_with( $sql, '_users' ) ? (string) $this->users : (string) $this->clinical; }
  throw new RuntimeException( 'Unexpected query' );
 }
 public function get_results( string $sql, $format ) { return $this->profiles; }
}
final class ProfileSnapshotTest extends TestCase {
 private function capture( SnapshotDatabase $db ): array {
  $names = array( 'users', 'clinics', 'members', 'appointments', 'events', 'signals', 'invites' );
  return Profile_Snapshot::capture( $db, array_combine( $names, array_map( static fn( $name ) => 'wp_bw_clinic_' . $name, $names ) ), '3', 123, 'https://booking.aladdinpop.com', 'bookwell-77703' );
 }
 public function test_snapshot_preserves_identity_and_always_rolls_back_without_accepting_cutover(): void {
  $db = new SnapshotDatabase(); $snapshot = $this->capture( $db );
  self::assertSame( $db->profiles, $snapshot['profiles'] );
  self::assertSame( 'sha256-project-colon-uid', $snapshot['identity_encoding'] );
  self::assertSame( 'bookwell-77703', $snapshot['firebase_project'] );
  self::assertFalse( $snapshot['writes_frozen'] );
  self::assertFalse( $snapshot['migration_accepted'] );
  self::assertSame( array( 'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ', 'START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY', 'ROLLBACK' ), $db->commands );
 }
 public function test_refuses_to_omit_clinical_records(): void {
  $db = new SnapshotDatabase(); $db->clinical = 1;
  try { $this->capture( $db ); self::fail( 'Clinical data was omitted' ); }
  catch ( RuntimeException $error ) { self::assertSame( 'clinical_migration_required', $error->getMessage() ); }
  self::assertSame( 'ROLLBACK', end( $db->commands ) );
 }
 public function test_unsupported_engine_and_incomplete_reads_fail_closed_and_rollback(): void {
  foreach ( array( 'engine', 'missing', 'count', 'limit' ) as $case ) {
   $db = new SnapshotDatabase();
   if ( 'engine' === $case ) { $db->engine = 'MyISAM'; }
   if ( 'missing' === $case ) { $db->profiles = null; }
   if ( 'count' === $case ) { $db->profiles = array(); }
   if ( 'limit' === $case ) { $db->users = 501; }
   try { $this->capture( $db ); self::fail( 'Unsafe snapshot accepted' ); }
   catch ( RuntimeException $error ) { self::assertStringStartsWith( 'snapshot_', $error->getMessage() ); }
   self::assertSame( 'ROLLBACK', end( $db->commands ) );
  }
 }
 public function test_transaction_start_failure_never_reads_profiles_or_claims_success(): void {
  $db = new SnapshotDatabase(); $db->fail = 'START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY';
  $this->expectExceptionMessage( 'snapshot_start_failed' ); $this->capture( $db );
 }
 public function test_rollback_failure_prevents_download_success(): void {
  $db = new SnapshotDatabase(); $db->fail = 'ROLLBACK';
  $this->expectExceptionMessage( 'snapshot_close_failed' ); $this->capture( $db );
 }
 public function test_missing_project_is_rejected_before_database_access(): void {
  $db = new SnapshotDatabase();
  try { Profile_Snapshot::capture( $db, array(), '3', 123, 'https://booking.aladdinpop.com', '' ); self::fail( 'Unknown project accepted' ); }
  catch ( RuntimeException $error ) { self::assertSame( 'snapshot_project_required', $error->getMessage() ); }
  self::assertSame( array(), $db->commands );
 }
 public function test_isolation_failure_never_starts_a_transaction(): void {
  $db = new SnapshotDatabase(); $db->fail = 'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ';
  try { $this->capture( $db ); self::fail( 'Isolation failure ignored' ); }
  catch ( RuntimeException $error ) { self::assertSame( 'snapshot_isolation_failed', $error->getMessage() ); }
  self::assertCount( 1, $db->commands );
 }

}
