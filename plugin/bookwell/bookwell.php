<?php
/**
 * Plugin Name:       Bookwell Appointments
 * Description:       Services, opening hours and online appointment booking with email confirmations.
 * Version:           0.4.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Ahmed Aladdin
 * Author URI:        https://aladdinpop.com
 * License:           GPL-2.0-or-later
 * Text Domain:       bookwell
 *
 * @package Bookwell
 */

defined( 'ABSPATH' ) || exit;

define( 'BOOKWELL_VERSION', '0.4.0' );
define( 'BOOKWELL_FILE', __FILE__ );
define( 'BOOKWELL_DIR', plugin_dir_path( __FILE__ ) );

require_once BOOKWELL_DIR . 'includes/class-slot-calculator.php';
require_once BOOKWELL_DIR . 'includes/class-plugin.php';
require_once BOOKWELL_DIR . 'includes/class-bookings.php';
require_once BOOKWELL_DIR . 'includes/class-email.php';
require_once BOOKWELL_DIR . 'includes/class-rest.php';
require_once BOOKWELL_DIR . 'includes/class-admin.php';
require_once BOOKWELL_DIR . 'includes/class-shortcode.php';

register_activation_hook( __FILE__, array( 'Bookwell\\Plugin', 'activate' ) );
add_action( 'plugins_loaded', array( 'Bookwell\\Plugin', 'boot' ) );
