<?php
/** Restore only the original studio presentation; default is a read-only preview. */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) { throw new RuntimeException( 'WP-CLI only.' ); }
$host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
if ( 'booking.aladdinpop.com' !== $host && ! ( defined( 'BOOKWELL_LOCAL_DEMO' ) && BOOKWELL_LOCAL_DEMO && in_array( $host, array( '127.0.0.1', 'localhost' ), true ) ) ) { throw new RuntimeException( 'Original studio host required.' ); }
$previous = get_option( 'bookwell_previous_front_settings' );
$theme = get_option( 'bookwell_previous_theme' );
if ( ! is_array( $previous ) || 'brightsmile' !== $theme || ! wp_get_theme( $theme )->exists() ) { throw new RuntimeException( 'Verified original presentation backups required.' ); }
foreach ( array( 'show_on_front', 'page_on_front', 'blogname', 'blogdescription' ) as $key ) { if ( ! array_key_exists( $key, $previous ) ) { throw new RuntimeException( 'Incomplete original settings.' ); } }
if ( 'page' !== $previous['show_on_front'] || ! get_post( (int) $previous['page_on_front'] ) || 'Bright Smile Studio' !== $previous['blogname'] ) { throw new RuntimeException( 'Unexpected original front page.' ); }
$pages = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => -1 ) );
$managed = array(); $restore = array();
foreach ( array( 'privacy', 'contact' ) as $slug ) {
 $page = get_page_by_path( $slug ); $content = get_option( 'bookwell_previous_' . $slug . '_content', null );
 if ( ! $page || ! is_string( $content ) ) { throw new RuntimeException( 'Original privacy/contact backup required.' ); }
 $restore[$page->ID] = $content;
}
foreach ( $pages as $page ) {
 if ( isset( $restore[$page->ID] ) ) { continue; }
 if ( '1' === get_post_meta( $page->ID, '_bookwell_marketing_migration', true ) || '1' === get_post_meta( $page->ID, '_bookwell_regional_marketing', true ) || ( 'platform' === get_post_meta( $page->ID, '_wp_page_template', true ) && in_array( get_page_uri( $page ), array( 'downloads', 'ar/downloads' ), true ) && has_shortcode( $page->post_content, 'bookwell_downloads' ) ) ) { $managed[] = $page->ID; }
}
if ( in_array( (int) $previous['page_on_front'], $managed, true ) ) { throw new RuntimeException( 'Original front page cannot be a managed marketing page.' ); }
$preview = array( 'host' => $host, 'theme' => $theme, 'front' => $previous, 'restoreContentIds' => array_keys( $restore ), 'draftMarketingIds' => $managed, 'clinicalRecordsTouched' => false );
WP_CLI::log( wp_json_encode( $preview ) );
if ( ! defined( 'BOOKWELL_RESTORE_STUDIO' ) || true !== BOOKWELL_RESTORE_STUDIO ) { WP_CLI::success( 'Read-only preview; no changes.' ); return; }
if ( get_option( 'bookwell_studio_restored' ) ) { WP_CLI::success( 'Already restored; no changes.' ); return; }
if ( ! add_option( 'bookwell_studio_restore_lock', time(), '', false ) ) { throw new RuntimeException( 'Restoration lock exists; inspect before retry.' ); }
// Keep the lock on any failure, so an uncertain partial action is never repeated blindly.
$snapshot = array( 'options' => array(), 'theme' => get_stylesheet(), 'pages' => array() );
foreach ( array( 'show_on_front', 'page_on_front', 'blogname', 'blogdescription', 'site_icon', 'bookwell_saas_enabled' ) as $key ) { $snapshot['options'][$key] = get_option( $key ); }
foreach ( array_merge( array_keys( $restore ), $managed ) as $id ) { $snapshot['pages'][$id] = array( 'post' => get_post( $id, ARRAY_A ), 'meta' => get_post_meta( $id ) ); }
if ( ! add_option( 'bookwell_before_studio_restoration', $snapshot, '', false ) ) { throw new RuntimeException( 'Restoration snapshot already exists; inspect before retry.' ); }
foreach ( $restore as $id => $content ) {
 $result = wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $content ) ), true );
 if ( is_wp_error( $result ) ) { throw new RuntimeException( 'Content restoration failed.' ); }
 delete_post_meta( $id, '_wp_page_template' );
}
foreach ( $managed as $id ) { $result = wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ), true ); if ( is_wp_error( $result ) ) { throw new RuntimeException( 'Marketing draft failed.' ); } }
foreach ( $previous as $key => $value ) { if ( in_array( $key, array( 'show_on_front', 'page_on_front', 'blogname', 'blogdescription' ), true ) ) { update_option( $key, $value ); } }
update_option( 'site_icon', (int) get_option( 'bookwell_previous_site_icon', 0 ) );
update_option( 'bookwell_saas_enabled', false, false );
switch_theme( $theme );
flush_rewrite_rules( false );
update_option( 'bookwell_studio_restored', gmdate( 'c' ), false );
delete_option( 'bookwell_studio_restore_lock' );
WP_CLI::success( 'Original studio presentation restored; content snapshot retained. No users, enquiries or clinic tables modified.' );
