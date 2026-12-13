<?php
/**
 * Plugin Name: Bookwell usage insights
 * Description: Anonymous product journeys, performance and friction; no account or clinical payloads.
 * Version: 0.1.0
 * Requires PHP: 8.1
 * Author: Ahmed Aladdin
 * License: GPL-2.0-or-later
 *
 * @package BookwellUsage
 */

namespace Bookwell\Usage;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/class-policy.php';
// phpcs:disable WordPress.DB.DirectDatabaseQuery -- controlled first-party usage tables.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- identifiers are fixed local table names.
/** Persist anonymous events and expose aggregate insights only to WordPress administrators. */
final class Plugin {
	/** Install isolated, versioned tables.
	 *
	 * @param bool $force Create isolated test tables without changing the live schema option.
	 */
	public static function install( bool $force = false ): void {
		if ( ! $force && '1' === get_option( 'bookwell_usage_schema' ) ) {
			return; }
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table     = $wpdb->prefix . 'bookwell_usage';
		$collation = $wpdb->get_charset_collate();
		dbDelta( "CREATE TABLE {$table} (\nid bigint(20) unsigned NOT NULL AUTO_INCREMENT,\nreceived_at bigint(20) NOT NULL,\nevent_hash char(64) NOT NULL,\nsession_hash char(64) NOT NULL,\nevent varchar(32) NOT NULL,\nscreen varchar(24) NOT NULL,\noutcome varchar(24) NOT NULL,\nduration int unsigned NOT NULL DEFAULT 0,\nplatform varchar(10) NOT NULL,\ndevice varchar(10) NOT NULL,\nlanguage char(2) NOT NULL,\nmode varchar(10) NOT NULL,\nPRIMARY KEY  (id),\nUNIQUE KEY event_hash (event_hash),\nKEY timeline (received_at),\nKEY journey (session_hash,id)\n) ENGINE=InnoDB {$collation};" );
		if ( ! $force && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) {
			update_option( 'bookwell_usage_schema', '1', false ); }
	}
	/** Register the bounded, same-origin batch collector. */
	public static function routes(): void {
		register_rest_route(
			'bookwell-usage/v1',
			'/events',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'collect' ),
				'permission_callback' => static function ( $request ) {
					return untrailingslashit( $request->get_header( 'origin' ) ) === untrailingslashit( home_url() );
				},
			)
		);
	}
	/** Validate a complete batch before inserting any event; retries are idempotent.
	 *
	 * @param \WP_REST_Request $request Same-origin event batch.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function collect( \WP_REST_Request $request ) {
		if ( ! Policy::tracking_allowed( (string) $request->get_header( 'dnt' ), (string) $request->get_header( 'sec-gpc' ) ) ) {
			$response = new \WP_REST_Response( null, 204 );
			$response->header( 'Cache-Control', 'private, no-store' );
			return $response;
		}
		if ( strlen( $request->get_body() ) > 20000 ) {
			return new \WP_Error( 'usage_size', 'Invalid usage batch.', array( 'status' => 413 ) ); }
		$data = $request->get_json_params();
		if ( ! is_array( $data ) || array_keys( $data ) !== array( 'events' ) || ! is_array( $data['events'] ) || count( $data['events'] ) < 1 || count( $data['events'] ) > 20 ) {
			return new \WP_Error( 'usage_batch', 'Invalid usage batch.', array( 'status' => 400 ) ); }
		$events = array();
		try {
			foreach ( $data['events'] as $event ) {
				if ( ! is_array( $event ) ) {
					return new \WP_Error( 'usage_event', 'Invalid usage event.', array( 'status' => 400 ) );
				}$events[] = Policy::event( $event );
			}
		} catch ( \InvalidArgumentException $error ) {
			return new \WP_Error( 'usage_event', 'Invalid usage event.', array( 'status' => 400 ) );}
		// Only an HMAC of the network address is used for a short-lived rate counter.
	 // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- raw value never persisted or returned, only HMACed.
		$network = hash_hmac( 'sha256', (string) floor( time() / 60 ) . sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ), wp_salt( 'nonce' ) );
		$rate    = 'bw_usage_' . substr( $network, 0, 32 );
		$count   = (int) get_transient( $rate );
		if ( $count >= 300 ) {
			return new \WP_Error( 'usage_rate', 'Try later.', array( 'status' => 429 ) );
		}set_transient( $rate, $count + 1, 120 );
		global $wpdb;
		$table    = $wpdb->prefix . 'bookwell_usage';
		$accepted = 0;
		foreach ( $events as $event ) {
			$record = array(
				'received_at'  => time(),
				'event_hash'   => hash_hmac( 'sha256', $event['id'], wp_salt( 'auth' ) ),
				'session_hash' => hash_hmac( 'sha256', gmdate( 'Y-m-d' ) . $event['session'], wp_salt( 'auth' ) ),
			);
			foreach ( array( 'event', 'screen', 'outcome', 'duration', 'platform', 'device', 'language', 'mode' )as$key ) {
				$record[ $key ] = $event[ $key ];}
			$columns = implode( ',', array_keys( $record ) );
			$formats = implode( ',', array_map( static fn( $value )=>is_int( $value ) ? '%d' : '%s', array_values( $record ) ) );
			// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- formats derive only from the fixed typed record.
			$saved = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} ({$columns}) VALUES ({$formats})", ...array_values( $record ) ) );
			if ( false === $saved ) {
				return new \WP_Error( 'usage_unavailable', 'Usage collection unavailable.', array( 'status' => 503 ) );
			}$accepted += (int) $saved;
		}
		if ( ! get_transient( 'bookwell_usage_cleanup' ) ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE received_at<%d", time() - 30 * DAY_IN_SECONDS ) );
			set_transient( 'bookwell_usage_cleanup', 1, DAY_IN_SECONDS );}
		$response = new \WP_REST_Response( array( 'accepted' => $accepted ), 202 );
		$response->header( 'Cache-Control', 'private, no-store' );
		$response->header( 'X-Robots-Tag', 'noindex' );
		return $response;
	}
	/** Load only the first-party structured event listener; Clarity remains separate. */
	public static function assets(): void {
		if ( is_admin() || ( is_user_logged_in() && current_user_can( 'manage_options' ) ) ) {
			return;}
		wp_enqueue_script( 'bookwell-usage', plugins_url( 'assets/usage.js', __FILE__ ), array(), (string) filemtime( __DIR__ . '/assets/usage.js' ), true );
		wp_add_inline_script(
			'bookwell-usage',
			'window.bookwellUsageConfig=' . wp_json_encode(
				array(
					'endpoint' => rest_url( 'bookwell-usage/v1/events' ),
					'language' => str_starts_with( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_PATH ), '/ar/' ) ? 'ar' : 'en',
				)
			) . ';',
			'before'
		);
	}
	/** Show only aggregate, anonymous engagement metrics in WordPress Tools. */
	public static function dashboard(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;}
		global $wpdb;
		$table = $wpdb->prefix . 'bookwell_usage';
		$since = time() - 30 * DAY_IN_SECONDS;
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT event,screen,outcome,device,language,COUNT(*) total,COUNT(DISTINCT session_hash) sessions,ROUND(AVG(duration)) average_ms FROM {$table} WHERE received_at>%d GROUP BY event,screen,outcome,device,language ORDER BY total DESC LIMIT 200", $since ), ARRAY_A );
		echo '<div class="wrap"><h1>Bookwell engagement</h1><p>Last 30 days. Anonymous sessions rotate daily and are not people or account counts. No names, emails, appointment details, URL parameters or call content are collected. Raw events expire after 30 days.</p><table class="widefat striped"><thead><tr>';
		foreach ( array( 'Event', 'Screen', 'Outcome', 'Device', 'Language', 'Events', 'Sessions', 'Average ms' )as$title ) {
			echo '<th>' . esc_html( $title ) . '</th>';
		}echo '</tr></thead><tbody>';
		foreach ( $rows as$row ) {
			echo '<tr>';
			foreach ( $row as$value ) {
				echo '<td>' . esc_html( $value ) . '</td>';
			}echo '</tr>';
		}echo '</tbody></table></div>';
	}
}
add_action( 'init', array( Plugin::class, 'install' ) );
add_action( 'rest_api_init', array( Plugin::class, 'routes' ) );
add_action( 'wp_enqueue_scripts', array( Plugin::class, 'assets' ) );
add_action(
	'admin_menu',
	static function () {
		add_management_page( 'Bookwell engagement', 'Bookwell engagement', 'manage_options', 'bookwell-engagement', array( Plugin::class, 'dashboard' ) );
	}
);
