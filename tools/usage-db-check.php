<?php
/** Validate anonymous event persistence with unique local/CI tables. */
if(!defined('WP_CLI')||!WP_CLI||!defined('BOOKWELL_LOCAL_DEMO')||!BOOKWELL_LOCAL_DEMO||!in_array(DB_NAME,array('bookwell','bookwell_migration_local'),true)){throw new RuntimeException('Isolated local/CI database required.');}
global $wpdb;$root=$args[0];require_once $root.'/plugin/bookwell-usage/bookwell-usage.php';
use Bookwell\Usage\Plugin;
function bw_usage_assert($condition,$message){if(!$condition){throw new RuntimeException($message);}}
function bw_usage_request($events){$r=new WP_REST_Request('POST');$r->set_header('origin',home_url());$r->set_header('Content-Type','application/json');$r->set_body(wp_json_encode(array('events'=>$events)));return $r;}
$prefix=$wpdb->prefix;$wpdb->prefix='bwusage_'.bin2hex(random_bytes(6)).'_';$table=$wpdb->prefix.'bookwell_usage';
try{
 $schema=get_option('bookwell_usage_schema');Plugin::install(true);bw_usage_assert($schema===get_option('bookwell_usage_schema'),'Test schema must not change live metadata');
 $event=array('id'=>'12345678-1234-4234-8234-123456789abc','session'=>'12345678-1234-4234-8234-123456789abd','event'=>'action_success','screen'=>'booking','outcome'=>'success','duration'=>140,'platform'=>'web','device'=>'mobile','language'=>'ar','mode'=>'browser');
 foreach(array('dnt','sec-gpc')as$header){$request=bw_usage_request(array($event));$request->set_header($header,'1');$response=Plugin::collect($request);bw_usage_assert($response instanceof WP_REST_Response&&204===$response->get_status(),'Respect explicit browser privacy signal');bw_usage_assert(0===(int)$wpdb->get_var("SELECT COUNT(*) FROM {$table}"),'Privacy signal must prevent any event insertion');}
 $first=Plugin::collect(bw_usage_request(array($event)));bw_usage_assert($first instanceof WP_REST_Response&&1===$first->get_data()['accepted'],'Accept valid event');
 $retry=Plugin::collect(bw_usage_request(array($event)));bw_usage_assert(0===$retry->get_data()['accepted'],'Deduplicate retries');
 $bad=$event;$bad['email']='private@example.invalid';bw_usage_assert(is_wp_error(Plugin::collect(bw_usage_request(array($bad)))),'Reject sensitive fields');
 $new=$event;$new['id']='12345678-1234-4234-8234-123456789abe';bw_usage_assert(is_wp_error(Plugin::collect(bw_usage_request(array($new,$bad)))),'Validate entire batch before any insert');bw_usage_assert(1===(int)$wpdb->get_var("SELECT COUNT(*) FROM {$table}"),'Invalid batch must not partially persist');
 $row=$wpdb->get_row("SELECT * FROM {$table} LIMIT 1",ARRAY_A);bw_usage_assert($row['session_hash']!==$event['session']&&!str_contains(wp_json_encode($row),'private@example.invalid'),'No raw identifiers or private text');
 $routes=rest_get_server()->get_routes();$permission=$routes['/bookwell-usage/v1/events'][0]['permission_callback'];$r=bw_usage_request(array($event));bw_usage_assert(true===$permission($r),'Allow same origin');$r->set_header('origin','https://other.invalid');bw_usage_assert(false===$permission($r),'Reject foreign origin');
 WP_CLI::success('Usage deduplication, batch atomicity, private-field rejection, hashed sessions and origin checks passed.');
}finally{$wpdb->query("DROP TABLE IF EXISTS {$table}");$wpdb->prefix=$prefix;}
