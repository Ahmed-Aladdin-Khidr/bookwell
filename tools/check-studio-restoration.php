<?php
if (!defined('BOOKWELL_LOCAL_DEMO') || !BOOKWELL_LOCAL_DEMO || DB_NAME !== 'bookwell_studio_restore_qa') { throw new RuntimeException('Disposable local restoration database required.'); }
$script=__DIR__.'/restore-studio.php';
function ensure_studio($ok,$message){if(!$ok)throw new RuntimeException($message);}
$old=wp_insert_post(array('post_type'=>'page','post_status'=>'publish','post_title'=>'Original studio','post_content'=>'Original synthetic studio'));
$mode=getenv('BOOKWELL_STUDIO_FRONT_MODE') ?: 'page';if(!in_array($mode,array('page','posts'),true)){throw new RuntimeException('Known original front mode required.');}if('posts'===$mode){$old=0;}
update_option('bookwell_previous_front_settings',array('show_on_front'=>$mode,'page_on_front'=>$old,'blogname'=>'Bright Smile Studio','blogdescription'=>'Fictional studio'));
update_option('bookwell_previous_theme','brightsmile');
foreach(array('privacy','contact')as$slug){update_option('bookwell_previous_'.$slug.'_content','Original '.$slug);}
global $wpdb;
$before_users=$wpdb->get_results("SELECT ID,user_login,user_email FROM {$wpdb->users} ORDER BY ID",ARRAY_A);
$before_options=array();foreach(array('show_on_front','page_on_front','blogname','blogdescription','site_icon','bookwell_saas_enabled')as$key)$before_options[$key]=get_option($key);
include $script;
foreach($before_options as$key=>$value)ensure_studio(get_option($key)===$value,'Preview mutated '.$key);
ensure_studio(!get_option('bookwell_before_studio_restoration'),'Preview made snapshot');
define('BOOKWELL_RESTORE_STUDIO',true);include $script;
ensure_studio(get_stylesheet()==='brightsmile','Theme not restored');
ensure_studio((int)get_option('page_on_front')===$old && get_option('show_on_front')===$mode,'Front not restored');
ensure_studio(!get_option('bookwell_saas_enabled'),'SaaS presentation still enabled');
foreach(array('privacy','contact')as$slug){$p=get_page_by_path($slug);ensure_studio($p->post_content==='Original '.$slug,'Content not restored');}
ensure_studio($before_users===$wpdb->get_results("SELECT ID,user_login,user_email FROM {$wpdb->users} ORDER BY ID",ARRAY_A),'Users changed');
$snapshot=get_option('bookwell_before_studio_restoration');ensure_studio(is_array($snapshot)&&count($snapshot['pages'])>2,'Missing rollback snapshot');
foreach($snapshot['pages']as$id=>$entry){if(!in_array($id,array(get_page_by_path('privacy')->ID,get_page_by_path('contact')->ID)))ensure_studio(get_post_status($id)==='draft','Marketing remains published');}
include $script;
ensure_studio($snapshot===get_option('bookwell_before_studio_restoration'),'Repeat replaced rollback snapshot');
// Exercise retained snapshot recovery only in this disposable database.
foreach($snapshot['pages']as$id=>$entry){$result=wp_update_post(wp_slash($entry['post']),true);ensure_studio(!is_wp_error($result),'Rollback post failed');foreach(get_post_meta($id)as$key=>$values)delete_post_meta($id,$key);foreach($entry['meta']as$key=>$values)foreach($values as$value)add_post_meta($id,$key,maybe_unserialize($value));}
foreach($snapshot['options']as$key=>$value)update_option($key,$value);switch_theme($snapshot['theme']);
foreach($before_options as$key=>$value)ensure_studio(get_option($key)===$value,'Rollback option mismatch '.$key);
ensure_studio($before_users===$wpdb->get_results("SELECT ID,user_login,user_email FROM {$wpdb->users} ORDER BY ID",ARRAY_A),'Rollback changed users');
WP_CLI::success('Independent WordPress: preview, restoration, managed-page drafting, repeat idempotence, snapshot rollback and user preservation passed.');
