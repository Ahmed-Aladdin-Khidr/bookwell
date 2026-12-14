<?php
/** Consistent snapshot checks against isolated CI MySQL only. Never production tables. */
if (!defined('WP_CLI') || !WP_CLI || !defined('BOOKWELL_LOCAL_DEMO') || !BOOKWELL_LOCAL_DEMO || !in_array(DB_NAME,array('bookwell_migration_local','bookwell'),true)) { throw new RuntimeException('Isolated local/CI WordPress database required.'); }
global $wpdb;$root=$args[0]??'';
foreach(array('class-store.php','class-migration-inventory.php','class-profile-snapshot.php','class-frozen-archive.php')as$file){require_once $root.'/plugin/bookwell-clinic/'.$file;}
use Bookwell\Clinic\Store;
use Bookwell\Clinic\Profile_Snapshot;
use Bookwell\Clinic\Frozen_Archive;
$old_marker=get_option('bw_clinic_cutover',false);$other=null;
$old_prefix=$wpdb->prefix;$wpdb->prefix='bwsnapshot_'.bin2hex(random_bytes(6)).'_';
$assert=static function($ok,$message){if(!$ok){throw new RuntimeException($message);}};
try{
 Store::install(true);$tables=array();foreach(array('users','clinics','members','appointments','events','signals','invites')as$name){$tables[$name]=Store::table($name);}
 $hash=hash('sha256','bookwell-77703:synthetic-snapshot-uid');
 $wpdb->insert($tables['users'],array('firebase_uid'=>$hash,'email'=>'snapshot@example.invalid','name'=>'Synthetic snapshot','created_at'=>123));
 $user=(int)$wpdb->insert_id;$assert($user>0,'Synthetic profile insert');
 $snapshot=Profile_Snapshot::capture($wpdb,$tables,'3',time(),'https://booking.aladdinpop.com','bookwell-77703');
 $assert(count($snapshot['profiles'])===1 && $snapshot['profiles'][0]['firebase_uid']===$hash,'Actual MySQL consistent read preserves identity');
 $assert($snapshot['migration_accepted']===false && $snapshot['writes_frozen']===false,'Snapshot cannot accept cutover');
 // Actual MySQL connection visibility: idle connections must prevent final export.
 add_option('bw_clinic_cutover',array('format'=>1,'paused_at'=>time()),'',false);
 $other=new mysqli(DB_HOST,DB_USER,DB_PASSWORD,DB_NAME);
 $assert(!$other->connect_errno,'Second isolated MySQL connection');
 $rejected=false;try{Frozen_Archive::capture($wpdb,$wpdb->options,$tables,'3',time(),'https://booking.aladdinpop.com','bookwell-77703');}catch(RuntimeException $error){$rejected=$error->getMessage()==='archive_database_not_quiet';}
 $assert($rejected,'Idle second database connection prevents final archive');
 $other->close();$other=null;
 $final=Frozen_Archive::capture($wpdb,$wpdb->options,$tables,'3',time(),'https://booking.aladdinpop.com','bookwell-77703');
 $assert($final['format']===2 && $final['writes_frozen']===true && $final['migration_accepted']===false,'Paused quiet database produces archive without activating migration');
 $assert($final['profiles']===$snapshot['profiles'],'Final archive preserves the same synthetic profile');
 delete_option('bw_clinic_cutover');
 $rejected=false;try{Frozen_Archive::capture($wpdb,$wpdb->options,$tables,'3',time(),'https://booking.aladdinpop.com','bookwell-77703');}catch(RuntimeException $error){$rejected=$error->getMessage()==='archive_gate_not_verified';}
 $assert($rejected,'Resumed gate prevents final archive');
 $wpdb->insert($tables['clinics'],array('name'=>'Synthetic clinic','slug'=>'snapshot-clinic','created_at'=>123));
 $clinic=(int)$wpdb->insert_id;$assert($clinic>0,'Read-only transaction was closed before subsequent writes');
 $wpdb->insert($tables['members'],array('clinic_id'=>$clinic,'user_id'=>$user,'role'=>'dentist','is_owner'=>1));
 $rejected=false;try{Profile_Snapshot::capture($wpdb,$tables,'3',time(),'https://booking.aladdinpop.com','bookwell-77703');}catch(RuntimeException $error){$rejected=$error->getMessage()==='clinical_migration_required';}
 $assert($rejected,'Actual clinical rows prevent partial export');
 $assert((int)$wpdb->get_var('SELECT COUNT(*) FROM '.$tables['users'])===1 && (int)$wpdb->get_var('SELECT COUNT(*) FROM '.$tables['clinics'])===1,'Rejected export preserves all records');
 WP_CLI::success('Read-only InnoDB profile snapshot, transaction close and clinical-data rejection passed.');
}finally{if($other instanceof mysqli){$other->close();}if(false===$old_marker){delete_option('bw_clinic_cutover');}else{update_option('bw_clinic_cutover',$old_marker,false);}foreach(array('signals','events','appointments','invites','members','clinics','users')as$name){$table=Store::table($name);$wpdb->query("DROP TABLE IF EXISTS {$table}");}$wpdb->prefix=$old_prefix;}
