<?php
/**
 * Explicit administrator-only platform content migration for hosts without SSH.
 *
 * @package BookwellMarketing
 */

namespace Bookwell\Marketing;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/class-installation-policy.php';
add_action(
	'admin_menu',
	static function () {
		add_management_page( 'Bookwell platform setup', 'Bookwell platform setup', 'manage_options', 'bookwell-platform-setup', __NAMESPACE__ . '\\setup_page' );
	}
);
/** Preview the precise migration before the authorized release action. */
function setup_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return; }
	echo '<div class="wrap"><h1>Bookwell platform setup</h1><p>This installs the editable English/Arabic platform and privacy pages, updates Contact Aladdin, and selects the platform home. Existing privacy/contact content and front-page settings are backed up. Clinic users and records are preserved.</p><p>Run only after release acceptance. The first product-design upgrade backs up and replaces the two managed home pages. Later runs preserve editorial changes.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="bookwell_platform_setup">';
	wp_nonce_field( 'bookwell_platform_setup' );
	submit_button( 'Install or verify platform pages' );
	echo '</form></div>';
}
add_action(
	'admin_post_bookwell_platform_setup',
	static function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Administrator required.', '', array( 'response' => 403 ) ); }
		check_admin_referer( 'bookwell_platform_setup' );
		if ( ! InstallationPolicy::allows( home_url( '/' ), defined( 'BOOKWELL_LOCAL_DEMO' ) && BOOKWELL_LOCAL_DEMO ) ) {
			wp_die( esc_html__( 'Bookwell marketing setup requires its separate approved host.', 'bookwell-marketing' ) ); }
		if ( ! add_option( 'bookwell_platform_migration_lock', time(), '', false ) ) {
			wp_die( 'Platform setup is already running. Review its status before retrying.' ); }
		try {
			add_option(
				'bookwell_previous_front_settings',
				array(
					'show_on_front'   => get_option( 'show_on_front' ),
					'page_on_front'   => get_option( 'page_on_front' ),
					'blogname'        => get_option( 'blogname' ),
					'blogdescription' => get_option( 'blogdescription' ),
				),
				'',
				false
			);
			define( 'BOOKWELL_RELEASE_MIGRATION', true );
			require __DIR__ . '/migrations/marketing.php';
			do_action( 'bookwell_platform_setup_complete' );
			flush_rewrite_rules( false );
		} finally {
			delete_option( 'bookwell_platform_migration_lock' ); }
		wp_safe_redirect( admin_url( 'tools.php?page=bookwell-platform-setup&complete=1' ) );
		exit;
	}
);
