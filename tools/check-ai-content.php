<?php
if (!defined('WP_CLI') || !WP_CLI || !defined('BOOKWELL_LOCAL_DEMO') || !BOOKWELL_LOCAL_DEMO || DB_NAME !== 'bookwell_migration_local') { throw new RuntimeException('Isolated fixture required'); }
$paths = ['platform','ar','privacy','ar/privacy','contact','ar/contact','egypt','ar/egypt','saudi-arabia','ar/saudi-arabia'];
$before=[];
foreach ($paths as $path) {
 $p=get_page_by_path($path); if (!$p) {throw new RuntimeException('Missing '.$path);}
 $before[$path]=$p->post_content;
 if (in_array($path,['platform','ar'],true)) {
  if (!str_contains($p->post_content,'bookwell-staff-ai-roadmap')) {throw new RuntimeException('Roadmap missing');}
  if (!metadata_exists('post',$p->ID,'_bookwell_home_before_design_3')) {throw new RuntimeException('Home backup missing');}
 } elseif (!metadata_exists('post',$p->ID,'_bookwell_before_ai_content_v1')) {throw new RuntimeException('AI copy backup missing '.$path);}
}
$p=get_page_by_path('ar/contact');$edit=$p->post_content.'<!-- Local editorial preservation sentinel -->';
try {
 wp_update_post(['ID'=>$p->ID,'post_content'=>wp_slash($edit)]);
 Bookwell\Marketing\install_home_design();Bookwell\Marketing\install_ai_content();
 foreach($paths as $path) { $expected=$path==='ar/contact'?$edit:$before[$path];if(get_page_by_path($path)->post_content!==$expected){throw new RuntimeException('Rerun overwrote '.$path);} }
 WP_CLI::success('Ten EN/AR pages, original backups, planned roadmap and rerun editorial preservation verified.');
} finally { wp_update_post(['ID'=>$p->ID,'post_content'=>wp_slash($before['ar/contact'])]); }
