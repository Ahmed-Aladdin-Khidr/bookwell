<?php
use Bookwell\Clinic\Frozen_Archive;
use PHPUnit\Framework\TestCase;
if ( ! defined( 'ARRAY_A' ) ) { define( 'ARRAY_A', 'ARRAY_A' ); }
require_once __DIR__ . '/fixtures/snapshot-database.php';
require_once __DIR__ . '/../plugin/bookwell-clinic/class-migration-inventory.php';
require_once __DIR__ . '/../plugin/bookwell-clinic/class-profile-snapshot.php';
require_once __DIR__ . '/../plugin/bookwell-clinic/class-frozen-archive.php';

final class ArchiveDatabase {
 public SnapshotDatabase $snapshot;
 public array $markers = array('paused-marker','paused-marker');
 public array $connections = array('0','0');
 public array $observations = array();
 public function __construct() { $this->snapshot = new SnapshotDatabase(); }
 public function prepare(string $sql,string $value):string { return $this->snapshot->prepare($sql,$value); }
 public function esc_like(string $value):string { return $value; }
 public function query(string $sql) { return $this->snapshot->query($sql); }
 public function get_results(string $sql,$format) { return $this->snapshot->get_results($sql,$format); }
 public function get_var(string $sql) {
  if(str_starts_with($sql,'SELECT option_value')) { $this->observations[]='gate'; return array_shift($this->markers); }
  if(str_contains($sql,'information_schema.PROCESSLIST')) { $this->observations[]='connections'; return array_shift($this->connections); }
  return $this->snapshot->get_var($sql);
 }
}
final class FrozenArchiveTest extends TestCase {
 private function capture(ArchiveDatabase $db,string $options='wp_options'):array {
  $names=array('users','clinics','members','appointments','events','signals','invites');
  return Frozen_Archive::capture($db,$options,array_combine($names,array_map(static fn($n)=>'wp_bw_clinic_'.$n,$names)),'3',123,'https://booking.aladdinpop.com','bookwell-77703');
 }
 public function test_final_archive_checks_gate_and_idle_connections_before_and_after_read_only_snapshot():void {
  $db=new ArchiveDatabase();$result=$this->capture($db);
  self::assertSame(2,$result['format']);self::assertTrue($result['writes_frozen']);self::assertFalse($result['migration_accepted']);
  self::assertSame($db->snapshot->profiles,$result['profiles']);
  self::assertSame(hash('sha256','paused-marker'),$result['freeze_evidence']['gate_sha256']);
  self::assertSame(array('gate','connections','gate','connections'),$db->observations);
  self::assertSame('ROLLBACK',end($db->snapshot->commands));
 }
 public function test_missing_gate_and_busy_or_unavailable_connection_observation_fail_before_export():void {
  foreach(array('missing','busy','unsupported','error')as$case){
   $db=new ArchiveDatabase();
   if($case==='missing'){$db->markers=array(null);}else{$db->connections=array(match($case){'busy'=>'1','unsupported'=>null,default=>false});}
   try{$this->capture($db);self::fail('Unsafe archive accepted');}catch(RuntimeException $e){self::assertStringStartsWith('archive_',$e->getMessage());}
   self::assertSame(array(),$db->snapshot->commands);
  }
 }
 public function test_changed_or_removed_gate_and_new_connection_reject_completed_snapshot():void {
  foreach(array('changed','removed','busy')as$case){
   $db=new ArchiveDatabase();
   if($case==='busy'){$db->connections=array('0','1');}else{$db->markers=array('paused-marker',$case==='changed'?'new-marker':null);}
   try{$this->capture($db);self::fail('Changed state accepted');}catch(RuntimeException $e){self::assertStringStartsWith('archive_',$e->getMessage());}
   self::assertSame('ROLLBACK',end($db->snapshot->commands));
  }
 }
 public function test_clinical_records_are_never_omitted_by_final_archive():void {
  $db=new ArchiveDatabase();$db->snapshot->clinical=1;
  $this->expectExceptionMessage('clinical_migration_required');$this->capture($db);
 }
 public function test_options_identifier_is_validated_before_database_access():void {
  $db=new ArchiveDatabase();
  try{$this->capture($db,'wp_options; DROP TABLE x');self::fail('Injected identifier accepted');}catch(RuntimeException $e){self::assertSame('archive_options_identifier_invalid',$e->getMessage());}
  self::assertSame(array(),$db->observations);
 }
}
