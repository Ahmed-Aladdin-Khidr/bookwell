<?php
/** Shared synthetic database adapter for snapshot boundary regressions. */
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
