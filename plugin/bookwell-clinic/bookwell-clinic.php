<?php
/**
 * Plugin Name: Bookwell Clinic
 * Description: Private clinic workspaces, verified Google identities and a bilingual appointment app.
 * Version: 0.1.0
 * Requires PHP: 8.1
 * Author: Ahmed Aladdin
 * License: GPL-2.0-or-later
 * Domain Path: /languages
 * Text Domain: bookwell-clinic
 *
 * @package BookwellClinic
 */

namespace Bookwell\Clinic;

defined( 'ABSPATH' ) || exit;
define( 'BOOKWELL_CLINIC_FILE', __FILE__ );
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'Firebase\\JWT\\';
		if ( str_starts_with( $class_name, $prefix ) ) {
			$name = substr( $class_name, strlen( $prefix ) );
			if ( preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $name ) ) {
				$path = __DIR__ . '/vendor/php-jwt/' . $name . '.php';
				if ( is_file( $path ) ) {
					require_once $path; }
			}
		}
	}
);
require_once __DIR__ . '/class-workflow.php';
require_once __DIR__ . '/class-identity.php';
require_once __DIR__ . '/class-cutover-gate.php';
add_filter( 'rest_pre_dispatch', array( Cutover_Gate::class, 'dispatch' ), 0, 3 );
add_action( 'admin_menu', array( Cutover_Gate::class, 'menu' ) );
add_action( 'admin_post_bookwell_clinic_cutover', array( Cutover_Gate::class, 'change' ) );
require_once __DIR__ . '/class-store.php';
require_once __DIR__ . '/class-migration-inventory.php';
require_once __DIR__ . '/class-profile-snapshot.php';
require_once __DIR__ . '/class-frozen-archive.php';
add_action( 'admin_post_bookwell_profile_snapshot', array( Profile_Snapshot::class, 'download' ) );
add_action( 'admin_post_bookwell_frozen_profile_snapshot', array( Profile_Snapshot::class, 'download_frozen' ) );
add_action( 'admin_menu', array( Migration_Inventory::class, 'menu' ) );
add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'bookwell-clinic', false, dirname( plugin_basename( BOOKWELL_CLINIC_FILE ) ) . '/languages' );
	}
);
require_once __DIR__ . '/class-auth.php';
require_once __DIR__ . '/class-api.php';
require_once __DIR__ . '/class-appointments.php';
require_once __DIR__ . '/class-calls.php';
require_once __DIR__ . '/site.php';
add_action( 'init', array( Store::class, 'install' ), 25 );
add_action( 'rest_api_init', array( Api::class, 'routes' ) );
add_action( 'rest_api_init', array( Appointments::class, 'routes' ) );
add_action( 'rest_api_init', array( Calls::class, 'routes' ) );
add_filter(
	'rest_post_dispatch',
	static function ( $response, $server, $request ) {
		if ( str_starts_with( $request->get_route(), '/bookwell-clinic/v1/' ) ) {
			$response->header( 'Cache-Control', 'private, no-store, max-age=0' );
			$response->header( 'X-Robots-Tag', 'noindex, nofollow' );
		}
		return $response;
	},
	10,
	3
);
