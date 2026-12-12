<?php
/** Synthetic workspace checks in a unique table prefix; never alter application records. */
if (!defined('WP_CLI') || !WP_CLI || !defined('BOOKWELL_LOCAL_DEMO') || !BOOKWELL_LOCAL_DEMO || !in_array(DB_NAME,array('bookwell_migration_local','bookwell'),true)) { throw new RuntimeException('Isolated local/CI WordPress database required.'); }
global $wpdb;$root=$args[0]??'';
foreach(array('class-store.php','class-auth.php','class-api.php')as$file){require_once $root.'/plugin/bookwell-clinic/'.$file;}
use Bookwell\Clinic\Store;
use Bookwell\Clinic\Api;
function bw_assert($ok,$message){if(!$ok){throw new RuntimeException($message);}}
function bw_core_request($method,$actor,$clinic=0,$body=array(),$extra=array()){
 global $wpdb;$user=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.Store::table('users').' WHERE id=%d',$actor),ARRAY_A);
 $request=new WP_REST_Request($method);$request->set_url_params(array_merge(array('clinic'=>$clinic),$extra));$request->set_attributes(array('bookwell_user'=>$user));$request->set_header('Content-Type','application/json');$request->set_body(wp_json_encode($body));return $request;
}
$old_prefix=$wpdb->prefix;$wpdb->prefix='bwcore_'.bin2hex(random_bytes(6)).'_';
try{
 $schema_before=get_option('bw_clinic_schema');Store::install(true);bw_assert($schema_before===get_option('bw_clinic_schema'),'Fixture schema isolation');$ids=array();
 foreach(array('owner','patient','staff','outsider')as$label){$wpdb->insert(Store::table('users'),array('firebase_uid'=>hash('sha256','fixture-'.$label),'email'=>$label.'@example.invalid','name'=>$label,'created_at'=>time()));bw_assert($wpdb->insert_id>0,'Create synthetic account');$ids[$label]=(int)$wpdb->insert_id;}
 $created=Api::clinics(bw_core_request('POST',$ids['owner'],0,array('name'=>'Synthetic clinic','timezone'=>'Africa/Cairo','request_id'=>'fixture-clinic-0001')));bw_assert($created instanceof WP_REST_Response && 201===$created->get_status(),'Create clinic');$data=$created->get_data();$clinic=$data['clinic_id'];
 $replayed=Api::clinics(bw_core_request('POST',$ids['owner'],0,array('name'=>'Synthetic clinic','timezone'=>'Africa/Cairo','request_id'=>'fixture-clinic-0001')));bw_assert(is_array($replayed)&&$replayed['clinic_id']===$clinic&&$replayed['replayed'],'Clinic retry idempotency');
 bw_assert(0===(int)$wpdb->get_var($wpdb->prepare('SELECT sample FROM '.Store::table('clinics').' WHERE id=%d',$clinic)),'Real clinic retention default');
 $join=Api::join(bw_core_request('POST',$ids['patient'],0,array('role'=>'dentist'),array('slug'=>$data['slug'])));bw_assert($clinic===$join['clinic_id'],'Patient joins clinic');bw_assert('patient'===Store::membership($clinic,$ids['patient'])['role'],'Client role escalation rejected');
 bw_assert(is_wp_error(Api::dashboard(bw_core_request('GET',$ids['outsider'],$clinic))),'Cross-tenant access rejected');
 bw_assert(is_wp_error(Api::invite(bw_core_request('POST',$ids['patient'],$clinic,array('email'=>'staff@example.invalid','role'=>'dentist')))),'Patient may not invite staff');
 $invite=Api::invite(bw_core_request('POST',$ids['owner'],$clinic,array('email'=>'staff@example.invalid','role'=>'receptionist')));bw_assert(isset($invite['token']),'Owner staff invitation');
 bw_assert(is_wp_error(Api::accept_invite(bw_core_request('POST',$ids['outsider'],0,array('token'=>$invite['token'])))),'Invitation email binding');
 $accepted=Api::accept_invite(bw_core_request('POST',$ids['staff'],0,array('token'=>$invite['token'])));bw_assert($clinic===$accepted['clinic_id'],'Invited staff joins');bw_assert('receptionist'===Store::membership($clinic,$ids['staff'])['role'],'Stored staff role');
 bw_assert(is_wp_error(Api::accept_invite(bw_core_request('POST',$ids['staff'],0,array('token'=>$invite['token'])))),'Invitation cannot replay');
 $visible=Api::dashboard(bw_core_request('GET',$ids['patient'],$clinic));foreach($visible['staff']as$person){bw_assert($person['role']==='dentist'?$person['name']==='owner':$person['name']==='', 'Patient sees professional dentist identity without reception profile disclosure');}

 $patch=Api::account(bw_core_request('PATCH',$ids['patient'],0,array('name'=>'Updated name','phone'=>'+20 000 000 000','language'=>'ar')));bw_assert($patch['saved'],'Save profile');$profile=Api::account(bw_core_request('GET',$ids['patient']));bw_assert('Updated name'===$profile['user']['name']&&'ar'===$profile['user']['language'],'Profile roundtrip');
 bw_assert(is_wp_error(Api::account(bw_core_request('DELETE',$ids['owner']))),'Owner cannot orphan workspace');
 bw_assert(is_wp_error(Api::account(bw_core_request('DELETE',$ids['patient']))),'Unprepared deletion rejected');$prepared=Api::account(bw_core_request('DELETE',$ids['patient'],0,array('prepare'=>true)));bw_assert($prepared['ready'],'Deletion prepared');bw_assert(Api::account(bw_core_request('GET',$ids['patient']))['user']['name']==='Updated name','Preparation preserves profile');Api::account(bw_core_request('DELETE',$ids['patient'],0,array('cancel'=>true)));bw_assert(is_wp_error(Api::account(bw_core_request('DELETE',$ids['patient'],0,array('confirm'=>true)))),'Cancelled preparation cannot delete');

 $wpdb->delete(Store::table('members'),array('clinic_id'=>$clinic,'user_id'=>$ids['staff']));bw_assert(is_wp_error(Api::dashboard(bw_core_request('GET',$ids['staff'],$clinic))),'Revocation takes effect immediately');
 $settings=Api::settings(bw_core_request('POST',$ids['owner'],$clinic,array('name'=>'Updated clinic','timezone'=>'UTC')));bw_assert($settings['saved'],'Owner updates clinic');bw_assert(is_wp_error(Api::settings(bw_core_request('POST',$ids['patient'],$clinic,array('name'=>'Forged clinic','timezone'=>'UTC')))),'Patient cannot change clinic settings');
 $deleted=Api::settings(bw_core_request('POST',$ids['owner'],$clinic,array('delete_workspace'=>true)));bw_assert($deleted['deleted'],'Owner deletes clinic');bw_assert(is_wp_error(Api::dashboard(bw_core_request('GET',$ids['patient'],$clinic))),'Deleted clinic inaccessible');
 Api::account(bw_core_request('DELETE',$ids['patient'],0,array('prepare'=>true)));$removed=Api::account(bw_core_request('DELETE',$ids['patient'],0,array('confirm'=>true)));bw_assert($removed['deleted']&&!$wpdb->get_var($wpdb->prepare('SELECT id FROM '.Store::table('users').' WHERE id=%d',$ids['patient'])),'Confirmed cleanup deletes profile');
 WP_CLI::success('Workspace creation, real retention, tenant isolation, invitation binding/replay, role boundaries and profile roundtrip passed.');
}finally{foreach(array('owner','patient','staff','outsider')as$label){delete_transient('bw_deleted_'.hash('sha256','fixture-'.$label));delete_transient('bw_delete_pending_'.hash('sha256','fixture-'.$label));}foreach(array('signals','events','appointments','invites','members','clinics','users')as$name){$table=Store::table($name);$wpdb->query("DROP TABLE IF EXISTS {$table}");}$wpdb->prefix=$old_prefix;}
