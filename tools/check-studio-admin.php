<?php
/** Actual WordPress action/nonce checks; disposable local database only. */
if (!defined('WP_CLI') || !WP_CLI || !defined('BOOKWELL_LOCAL_DEMO') || !BOOKWELL_LOCAL_DEMO || DB_NAME !== 'bookwell_studio_restore_qa') { throw new RuntimeException('Disposable local restoration database required.'); }
require __DIR__.'/../plugin/bookwell-marketing/studio-restoration.php';
$case=getenv('BOOKWELL_RESTORE_TEST_CASE');
if (!in_array($case,array('anonymous','bad-nonce','wrong-mode-nonce','preview','apply'),true)) {throw new RuntimeException('Explicit test case required.');}
$admins=get_users(array('role'=>'administrator','number'=>1));
wp_set_current_user('anonymous'===$case ? 0 : $admins[0]->ID);
$mode=in_array($case,array('wrong-mode-nonce','apply'),true)?'apply':'preview';
$_POST['mode']=$mode;
$_REQUEST['_wpnonce']='bad-nonce'===$case?'invalid':wp_create_nonce('bookwell_studio_restore_'.('wrong-mode-nonce'===$case?'preview':$mode));
if ('apply'===$case) {delete_option('bookwell_studio_restored');delete_option('bookwell_before_studio_restoration');delete_option('bookwell_studio_restore_lock');}
$before=get_option('bookwell_saas_enabled');$snapshot=get_option('bookwell_before_studio_restoration');
final class BookwellStudioTestResponse extends RuntimeException {public $response;public function __construct($message,$response){parent::__construct(wp_strip_all_tags($message));$this->response=$response;}}
add_filter('wp_die_handler',static function(){return static function($message,$title='',$args=array()){throw new BookwellStudioTestResponse($message,$args['response']??500);};},999);
try {do_action('admin_post_bookwell_studio_restore');throw new RuntimeException('Action did not return its bounded response.');}
catch(BookwellStudioTestResponse $result){
 $expected=in_array($case,array('preview','apply'),true)?200:403;
 if($result->response!==$expected)throw new RuntimeException('Unexpected response: '.$result->response.' '.$result->getMessage());
 if('apply'!==$case && (get_option('bookwell_saas_enabled')!==$before || get_option('bookwell_before_studio_restoration')!==$snapshot))throw new RuntimeException('Non-apply request mutated presentation.');
 if('preview'===$case && !defined('BOOKWELL_RESTORE_STUDIO_ADMIN'))throw new RuntimeException('Preview did not run guarded operation.');
 if('apply'===$case && (get_stylesheet()!=='brightsmile'||!get_option('bookwell_studio_restored')))throw new RuntimeException('Valid administrator apply failed.');
 WP_CLI::success($case.' actual WordPress action response '.$expected.'; scoped mutation checks passed.');
}
