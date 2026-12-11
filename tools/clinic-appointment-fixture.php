<?php
/** Isolated fixture for parallel appointment requests; never changes production tables. */
if(!defined('WP_CLI')||!WP_CLI||!defined('BOOKWELL_LOCAL_DEMO')||!BOOKWELL_LOCAL_DEMO||!in_array(DB_NAME,array('bookwell','bookwell_migration_local'),true)){throw new RuntimeException('Isolated local/CI database required.');}
global $wpdb;$root=$args[0];$action=$args[1];$file=$args[2];
foreach(array('class-workflow.php','class-store.php','class-auth.php','class-api.php','class-appointments.php')as$name){require_once $root.'/plugin/bookwell-clinic/'.$name;}
use Bookwell\Clinic\Store;use Bookwell\Clinic\Api;use Bookwell\Clinic\Appointments;
function bw_appointment_request($actor,$clinic,$body,$appointment=0){global $wpdb;$r=new WP_REST_Request('POST');$r->set_url_params(array('clinic'=>$clinic,'appointment'=>$appointment));$r->set_attributes(array('bookwell_user'=>$wpdb->get_row($wpdb->prepare('SELECT * FROM '.Store::table('users').' WHERE id=%d',$actor),ARRAY_A)));$r->set_header('Content-Type','application/json');$r->set_body(wp_json_encode($body));return $r;}
if('setup'===$action){$fixture=array('prefix'=>'bwappoint_'.bin2hex(random_bytes(6)).'_','starts_at'=>time()+600);file_put_contents($file,wp_json_encode($fixture));chmod($file,0600);}else{$fixture=json_decode(file_get_contents($file),true);}
if(!preg_match('/^bwappoint_[a-f0-9]{12}_$/',$fixture['prefix']??'')){throw new RuntimeException('Invalid fixture prefix.');}$wpdb->prefix=$fixture['prefix'];
if('setup'===$action){
 Store::install(true);
 foreach(array('dentist','patient1','patient2','receptionist')as$role){$wpdb->insert(Store::table('users'),array('firebase_uid'=>hash('sha256',$role),'email'=>$role.'@example.invalid','name'=>$role,'created_at'=>time()));$fixture[$role]=(int)$wpdb->insert_id;}
 $created=Api::clinics(bw_appointment_request($fixture['dentist'],0,array('name'=>'Concurrent fixture','timezone'=>'UTC','request_id'=>'parallel-clinic-0001')));if(!$created instanceof WP_REST_Response){throw new RuntimeException('Could not create fixture clinic.');}$fixture['clinic']=$created->get_data()['clinic_id'];
 foreach(array('patient1'=>'patient','patient2'=>'patient','receptionist'=>'receptionist')as$key=>$role){$wpdb->insert(Store::table('members'),array('clinic_id'=>$fixture['clinic'],'user_id'=>$fixture[$key],'role'=>$role,'is_owner'=>0));}
 file_put_contents($file,wp_json_encode($fixture));echo wp_json_encode(array('ready'=>true));
}elseif(in_array($action,array('book1','book2'),true)){
 $index=substr($action,-1);$result=Appointments::book(bw_appointment_request($fixture['patient'.$index],$fixture['clinic'],array('dentist_id'=>$fixture['dentist'],'starts_at'=>$fixture['starts_at'],'mode'=>'clinic','request_id'=>'parallel-booking-000'.$index)));
 echo wp_json_encode(is_wp_error($result)?array('status'=>$result->get_error_data()['status'],'code'=>$result->get_error_code()):array('status'=>$result instanceof WP_REST_Response?$result->get_status():200,'result'=>$result instanceof WP_REST_Response?$result->get_data():$result));
}elseif('workflow'===$action){
 $table=Store::table('appointments');$row=$wpdb->get_row("SELECT * FROM {$table} LIMIT 1",ARRAY_A);$id=(int)$row['id'];$patient=(int)$row['patient_id'];
 $cases=array(array($patient,'arrival_requested',1,true),array($patient,'checked_in',2,false),array($fixture['receptionist'],'checked_in',2,true),array($fixture['receptionist'],'in_consultation',3,false),array($fixture['dentist'],'in_consultation',3,true),array($fixture['dentist'],'completed',4,true));
 foreach($cases as[$actor,$next,$version,$allowed]){$result=Appointments::state(bw_appointment_request($actor,$fixture['clinic'],array('status'=>$next,'version'=>$version),$id));if($allowed===is_wp_error($result)){throw new RuntimeException('Incorrect role transition: '.$next);}}
 echo wp_json_encode(array('workflow'=>true));
}elseif('cleanup'===$action){foreach(array('signals','events','appointments','invites','members','clinics','users')as$name){$table=Store::table($name);$wpdb->query("DROP TABLE IF EXISTS {$table}");}echo wp_json_encode(array('cleaned'=>true));
}else{throw new RuntimeException('Unknown fixture action.');}
