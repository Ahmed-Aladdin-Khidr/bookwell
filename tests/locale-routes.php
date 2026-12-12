<?php
/** Isolated locale routing fixture, invoked by test_localization.py. */
define( 'ABSPATH', __DIR__ );
$fixture = json_decode( $argv[1], true );
$_SERVER['REQUEST_URI'] = $fixture['path'];
$_GET = $fixture['query'] ?? array();
foreach ( $fixture['constants'] ?? array() as $key => $value ) {
	define( $key, $value );
}
function is_admin() { global $fixture; return $fixture['admin'] ?? false; }
function wp_doing_ajax() { global $fixture; return $fixture['ajax'] ?? false; }
function wp_doing_cron() { global $fixture; return $fixture['cron'] ?? false; }
function wp_parse_url( $value, $component ) { return parse_url( $value, $component ); }
function sanitize_text_field( $value ) { return strip_tags( $value ); }
function wp_unslash( $value ) { return stripslashes( $value ); }
$hooks = array();
function add_filter( $name, $callback, $priority ) { global $hooks; $hooks[ $name ] = $priority; }
require __DIR__ . '/../hosted/bookwell-locale.php';
echo json_encode( array( 'locale' => bookwell_public_page_locale( 'fr_FR' ), 'hooks' => $hooks ) );
