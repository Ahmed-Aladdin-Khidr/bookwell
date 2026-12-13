<?php
use Bookwell\Clinic\Migration_Inventory;
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../plugin/bookwell-clinic/class-migration-inventory.php';

final class MigrationInventoryDatabase {
	public array $queries = array();
	public bool $missing = false;
	public bool $fail_count = false;
	public function esc_like( string $value ): string { return $value; }
	public function prepare( string $sql, string $value ): string { return str_replace( '%s', "'{$value}'", $sql ); }
	public function get_var( string $sql ) {
		$this->queries[] = $sql;
		if ( preg_match( "/^SHOW TABLES LIKE '([a-z_]+)'$/", $sql, $match ) ) { return $this->missing ? null : $match[1]; }
		if ( ! str_starts_with( $sql, 'SELECT COUNT(*) FROM ' ) ) { throw new RuntimeException( 'Unexpected nonaggregate query' ); }
		if ( $this->fail_count ) { return null; }
		return str_contains( $sql, ' WHERE ' ) || str_contains( $sql, ' LEFT JOIN ' ) ? '0' : '2';
	}
}
final class MigrationInventoryTest extends TestCase {
	private function tables(): array {
		return array_combine( array( 'users', 'clinics', 'members', 'appointments', 'events', 'signals', 'invites' ), array_map( static fn ( $name ) => 'wp_bw_clinic_' . $name, array( 'users', 'clinics', 'members', 'appointments', 'events', 'signals', 'invites' ) ) );
	}
	public function test_inventory_uses_only_bounded_aggregate_reads_and_never_accepts_migration(): void {
		$db = new MigrationInventoryDatabase();
		$report = Migration_Inventory::collect( $db, $this->tables(), '3' );
		self::assertTrue( $report['read_only'] );
		self::assertFalse( $report['migration_accepted'] );
		self::assertFalse( $report['exported_personal_records'] );
		self::assertCount( 7, $report['counts'] );
		self::assertSame( 2, $report['counts']['users'] );
		self::assertSame( 0, $report['integrity']['orphan_appointments'] );
		foreach ( $db->queries as $query ) { self::assertMatchesRegularExpression( '/^(SHOW TABLES LIKE|SELECT COUNT\(\*\) FROM)/', $query ); }
		self::assertStringNotContainsString( 'SELECT *', implode( "\n", $db->queries ) );
	}
	public function test_unsupported_schema_and_injected_identifier_fail_before_querying(): void {
		foreach ( array( array( $this->tables(), '4' ), array( array_replace( $this->tables(), array( 'users' => 'wp_bw_clinic_users; DELETE FROM other' ) ), '3' ) ) as [ $tables, $schema ] ) {
			$db = new MigrationInventoryDatabase();
			try { Migration_Inventory::collect( $db, $tables, $schema ); self::fail( 'Accepted an unreviewed schema/identifier' ); } catch ( RuntimeException $error ) { self::assertNotSame( '', $error->getMessage() ); }
			self::assertSame( array(), $db->queries );
		}
	}
	public function test_missing_table_does_not_become_an_empty_successful_inventory(): void {
		$db = new MigrationInventoryDatabase(); $db->missing = true;
		$this->expectExceptionMessage( 'source_table_missing' );
		Migration_Inventory::collect( $db, $this->tables(), '3' );
	}
	public function test_failed_count_does_not_become_a_misleading_zero(): void {
		$db = new MigrationInventoryDatabase(); $db->fail_count = true;
		$this->expectExceptionMessage( 'source_count_failed' );
		Migration_Inventory::collect( $db, $this->tables(), '3' );
	}
}
