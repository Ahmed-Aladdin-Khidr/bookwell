<?php
/** Real REST dispatch checks against isolated CI WordPress only. */
if (!defined('WP_CLI') || !WP_CLI || !defined('BOOKWELL_LOCAL_DEMO') || !BOOKWELL_LOCAL_DEMO || !in_array(DB_NAME,array('bookwell_migration_local','bookwell'),true)) { throw new RuntimeException('Isolated local/CI WordPress database required.'); }
$root=$args[0]??'';require_once $root.'/plugin/bookwell-clinic/class-cutover-gate.php';require_once $root.'/plugin/bookwell-clinic/class-store.php';
use Bookwell\Clinic\Cutover_Gate;
use Bookwell\Clinic\Store;
global $wpdb;$old_prefix=$wpdb->prefix;$old_marker=get_option('bw_clinic_cutover',false);$wpdb->prefix='bwgate_'.bin2hex(random_bytes(6)).'_';
$assert=static function($ok,$message){if(!$ok){throw new RuntimeException($message);}};
$called=0;$callback=static function()use(&$called){++$called;return array('ok'=>true);};
$server=rest_get_server();
register_rest_route('bookwell-clinic/v1','/cutover-probe',array('methods'=>'GET, POST, PATCH, DELETE','permission_callback'=>'__return_true','callback'=>$callback),true);
register_rest_route('bookwell/v1','/cutover-probe',array('methods'=>'GET','permission_callback'=>'__return_true','callback'=>$callback),true);
add_filter('rest_pre_dispatch',array(Cutover_Gate::class,'dispatch'),0,3);
try{
 delete_option('bw_clinic_cutover');
 $assert(rest_do_request(new WP_REST_Request('GET','/bookwell-clinic/v1/cutover-probe'))->get_status()===200 && $called===1,'Open gate leaves clinic dispatch unchanged');
 add_option('bw_clinic_cutover',array('format'=>1,'paused_at'=>time()),'',false);
 foreach(array('GET','POST','PATCH','DELETE')as$method){$response=rest_do_request(new WP_REST_Request($method,'/bookwell-clinic/v1/cutover-probe'));$assert($response->get_status()===503 && $response->get_data()['code']==='clinic_migration_pending','All clinic methods paused before route callback');}
 $assert($called===1,'No paused callback executed');
 $assert(rest_do_request(new WP_REST_Request('GET','/bookwell/v1/cutover-probe'))->get_status()===200 && $called===2,'Other plugin namespaces remain available');
 $sentinel=new WP_Error('sentinel','Existing result');$request=new WP_REST_Request('GET','/bookwell-clinic/v10/cutover-probe');$assert(Cutover_Gate::dispatch($sentinel,$server,$request)===$sentinel,'Namespace boundary preserves unrelated results');
 Store::install(true);$table=Store::table('users');$assert($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)))===null,'Schema writes paused even for explicit installer');
 $before=$wpdb->num_queries;Store::cleanup();$assert($wpdb->num_queries===$before,'Cleanup returns before mutation queries');
 update_option('bw_clinic_cutover','malformed');$assert(Cutover_Gate::frozen(),'Malformed marker fails closed');
 delete_option('bw_clinic_cutover');$assert(rest_do_request(new WP_REST_Request('GET','/bookwell-clinic/v1/cutover-probe'))->get_status()===200 && $called===3,'Explicit resume restores dispatch');
 WP_CLI::success('Clinic-only pause/resume, REST pre-dispatch, schema/cleanup protection and namespace isolation passed.');
}finally{if(false===$old_marker){delete_option('bw_clinic_cutover');}else{update_option('bw_clinic_cutover',$old_marker,false);}$wpdb->prefix=$old_prefix;remove_filter('rest_pre_dispatch',array(Cutover_Gate::class,'dispatch'),0);}
