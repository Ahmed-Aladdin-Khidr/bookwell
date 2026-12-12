<?php
/** Repeatable explicit content migration. */
if((!defined('WP_CLI')||!WP_CLI)&&!defined('BOOKWELL_RELEASE_MIGRATION')){throw new RuntimeException('WP-CLI only.');}
$ar=get_page_by_path('ar');if(!$ar||!get_option('bookwell_saas_enabled')){throw new RuntimeException('Install accepted platform marketing first.');}
foreach(array(array('downloads','Get Bookwell',0),array('downloads','استخدم بوكوِل',$ar->ID))as$item){[$slug,$title,$parent]=$item;$path=($parent?'ar/':'').$slug;if(get_page_by_path($path)){continue;}$id=wp_insert_post(array('post_type'=>'page','post_status'=>'publish','post_name'=>$slug,'post_title'=>$title,'post_parent'=>$parent,'post_content'=>'<!-- wp:shortcode -->[bookwell_downloads]<!-- /wp:shortcode -->'),true);if(is_wp_error($id)){throw new RuntimeException('Download page installation failed.');}update_post_meta($id,'_wp_page_template','platform');}
if(defined('WP_CLI')&&WP_CLI){WP_CLI::success('English and Arabic download pages available.');}
