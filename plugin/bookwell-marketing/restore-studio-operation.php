<?php
/** Guarded studio restoration operation; loaded only by explicit admin/CLI entry points.
 *
 * @package BookwellMarketing
 */

if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && ! ( defined( 'BOOKWELL_RESTORE_STUDIO_ADMIN' ) && BOOKWELL_RESTORE_STUDIO_ADMIN && current_user_can( 'manage_options' ) ) ) {
	throw new RuntimeException( 'Authorized restoration context required.' ); }
$report = static function ( string $message ): void {
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		WP_CLI::log( $message );
	} else {
		echo esc_html( $message ) . "\\n";
	} };
$host   = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
if ( 'booking.aladdinpop.com' !== $host && ! ( defined( 'BOOKWELL_LOCAL_DEMO' ) && BOOKWELL_LOCAL_DEMO && in_array( $host, array( '127.0.0.1', 'localhost' ), true ) ) ) {
	throw new RuntimeException( 'Original studio host required.' ); }
$previous = get_option( 'bookwell_previous_front_settings' );
$theme    = get_option( 'bookwell_previous_theme' );
if ( ! is_array( $previous ) || 'brightsmile' !== $theme || ! wp_get_theme( $theme )->exists() ) {
	throw new RuntimeException( 'Verified original presentation backups required.' ); }
foreach ( array( 'show_on_front', 'page_on_front', 'blogname', 'blogdescription' ) as $key ) {
	if ( ! array_key_exists( $key, $previous ) ) {
		throw new RuntimeException( 'Incomplete original settings.' ); }
}
$studio_static_front = 'page' === $previous['show_on_front'] && get_post( (int) $previous['page_on_front'] );
$studio_theme_front  = 'posts' === $previous['show_on_front'] && 0 === (int) $previous['page_on_front'] && is_file( get_theme_root() . '/brightsmile/templates/front-page.html' );
if ( ( ! $studio_static_front && ! $studio_theme_front ) || 'Bright Smile Studio' !== $previous['blogname'] ) {
	throw new RuntimeException( 'Unexpected original front page.' ); }
$studio_pages = get_posts(
	array(
		'post_type'   => 'page',
		'post_status' => array( 'publish', 'draft', 'private' ),
		'numberposts' => -1,
	)
);
$managed      = array();
$restore      = array();
foreach ( array( 'privacy', 'contact' ) as $slug ) {
	$studio_page = get_page_by_path( $slug );
	$content     = get_option( 'bookwell_previous_' . $slug . '_content', null );
	if ( ! $studio_page ) {
		throw new RuntimeException( 'Expected managed page is missing.' ); }
	if ( 'privacy' === $slug && null === $content ) {
		$original_policy_id = (int) get_option( 'wp_page_for_privacy_policy' );
		if ( '1' !== get_post_meta( $studio_page->ID, '_bookwell_marketing_migration', true ) || $original_policy_id === $studio_page->ID || ! get_post( $original_policy_id ) || '1' === get_post_meta( $original_policy_id, '_bookwell_marketing_migration', true ) ) {
			throw new RuntimeException( 'Unchanged original privacy policy required.' ); }
		continue;
	}
	if ( ! is_string( $content ) ) {
		throw new RuntimeException( 'Original privacy/contact backup required.' ); }
	$restore[ $studio_page->ID ] = $content;
}
foreach ( $studio_pages as $studio_page ) {
	if ( isset( $restore[ $studio_page->ID ] ) ) {
		continue; }
	if ( '1' === get_post_meta( $studio_page->ID, '_bookwell_marketing_migration', true ) || '1' === get_post_meta( $studio_page->ID, '_bookwell_regional_marketing', true ) || ( 'platform' === get_post_meta( $studio_page->ID, '_wp_page_template', true ) && in_array( get_page_uri( $studio_page ), array( 'downloads', 'ar/downloads' ), true ) && has_shortcode( $studio_page->post_content, 'bookwell_downloads' ) ) ) {
		$managed[] = $studio_page->ID; }
}
if ( in_array( (int) $previous['page_on_front'], $managed, true ) ) {
	throw new RuntimeException( 'Original front page cannot be a managed marketing page.' ); }
$studio_preview = array(
	'host'                   => $host,
	'theme'                  => $theme,
	'front'                  => $previous,
	'restoreContentIds'      => array_keys( $restore ),
	'draftMarketingIds'      => $managed,
	'clinicalRecordsTouched' => false,
);
$report( wp_json_encode( $studio_preview ) );
if ( ! defined( 'BOOKWELL_RESTORE_STUDIO' ) || true !== BOOKWELL_RESTORE_STUDIO ) {
	$report( 'Read-only preview; no changes.' );
	return; }
if ( get_option( 'bookwell_studio_restored' ) ) {
	$report( 'Already restored; no changes.' );
	return; }
if ( ! add_option( 'bookwell_studio_restore_lock', time(), '', false ) ) {
	throw new RuntimeException( 'Restoration lock exists; inspect before retry.' ); }
// Keep the lock on any failure, so an uncertain partial action is never repeated blindly.
$snapshot = array(
	'options' => array(),
	'theme'   => get_stylesheet(),
	'pages'   => array(),
);
foreach ( array( 'show_on_front', 'page_on_front', 'blogname', 'blogdescription', 'site_icon', 'bookwell_saas_enabled' ) as $key ) {
	$snapshot['options'][ $key ] = get_option( $key ); }
foreach ( array_merge( array_keys( $restore ), $managed ) as $studio_id ) {
	$snapshot['pages'][ $studio_id ] = array(
		'post' => get_post( $studio_id, ARRAY_A ),
		'meta' => get_post_meta( $studio_id ),
	); }
if ( ! add_option( 'bookwell_before_studio_restoration', $snapshot, '', false ) ) {
	throw new RuntimeException( 'Restoration snapshot already exists; inspect before retry.' ); }
foreach ( $restore as $studio_id => $content ) {
	$result = wp_update_post(
		array(
			'ID'           => $studio_id,
			'post_content' => wp_slash( $content ),
			'post_title'   => get_page_by_path( 'contact' )->ID === $studio_id ? 'Contact' : get_post_field( 'post_title', $studio_id ),
		),
		true
	);
	if ( is_wp_error( $result ) ) {
		throw new RuntimeException( 'Content restoration failed.' ); }
	if ( get_page_by_path( 'contact' )->ID === $studio_id ) {
		update_post_meta( $studio_id, '_wp_page_template', 'page-landing' );
	} else {
		delete_post_meta( $studio_id, '_wp_page_template' );
	}
}
foreach ( $managed as $studio_id ) {
	$result = wp_update_post(
		array(
			'ID'          => $studio_id,
			'post_status' => 'draft',
		),
		true
	);
	if ( is_wp_error( $result ) ) {
		throw new RuntimeException( 'Marketing draft failed.' ); }
}
foreach ( $previous as $key => $value ) {
	if ( in_array( $key, array( 'show_on_front', 'page_on_front', 'blogname', 'blogdescription' ), true ) ) {
		update_option( $key, $value ); }
}
update_option( 'site_icon', (int) get_option( 'bookwell_previous_site_icon', 0 ) );
update_option( 'bookwell_saas_enabled', false, false );
switch_theme( $theme );
flush_rewrite_rules( false );
update_option( 'bookwell_studio_restored', gmdate( 'c' ), false );
delete_option( 'bookwell_studio_restore_lock' );
$report( 'Original studio presentation restored; content snapshot retained. No users, enquiries or clinic tables modified.' );
