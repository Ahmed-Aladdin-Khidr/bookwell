<?php
/**
 * Bootstrap: services post type, settings, install.
 *
 * @package Bookwell
 */

namespace Bookwell;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin wiring.
 */
final class Plugin {

	const OPTION = 'bookwell_settings';

	/**
	 * Hook everything up.
	 */
	public static function boot(): void {
		add_action( 'init', array( __CLASS__, 'register_service_type' ) );
		add_action( 'rest_api_init', array( Rest::class, 'register_routes' ) );
		Admin::boot();
		Shortcode::boot();
	}

	/**
	 * Create the bookings table and default settings.
	 */
	public static function activate(): void {
		Bookings::install();
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, self::defaults() );
		}
		if ( did_action( 'init' ) ) {
			self::register_service_type();
			flush_rewrite_rules();
		} else {
			add_action(
				'init',
				static function () {
					self::register_service_type();
					flush_rewrite_rules();
				},
				99
			);
		}
	}

	/**
	 * Default opening hours: Mon-Fri 09:00-17:00, Sat 10:00-14:00.
	 *
	 * @return array
	 */
	public static function defaults(): array {
		return array(
			'hours'        => array(
				1 => array( '09:00', '17:00' ),
				2 => array( '09:00', '17:00' ),
				3 => array( '09:00', '17:00' ),
				4 => array( '09:00', '17:00' ),
				5 => array( '09:00', '17:00' ),
				6 => array( '10:00', '14:00' ),
			),
			'step'         => 30,
			'days_ahead'   => 30,
			'notify_email' => get_option( 'admin_email' ),
		);
	}

	/**
	 * Saved settings merged over defaults.
	 *
	 * @return array
	 */
	public static function settings(): array {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * "Service" post type; duration and price live in post meta.
	 */
	public static function register_service_type(): void {
		register_post_type(
			'bookwell_service',
			array(
				'labels'       => array(
					'name'          => __( 'Services', 'bookwell' ),
					'singular_name' => __( 'Service', 'bookwell' ),
					'add_new_item'  => __( 'Add service', 'bookwell' ),
				),
				'public'       => true,
				'has_archive'  => 'services',
				'rewrite'      => array(
					'slug'       => 'services',
					'with_front' => false,
				),
				'menu_icon'    => 'dashicons-calendar-alt',
				'show_ui'      => true,
				'show_in_menu' => 'bookwell',
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
			)
		);
		foreach ( array( 'bookwell_duration', 'bookwell_price' ) as $key ) {
			register_post_meta(
				'bookwell_service',
				$key,
				array(
					'type'              => 'integer',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'absint',
					'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
	}

	/**
	 * Published services as plain arrays.
	 *
	 * @return array[]
	 */
	public static function services(): array {
		$posts = get_posts(
			array(
				'post_type'   => 'bookwell_service',
				'post_status' => 'publish',
				'numberposts' => 50,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
		return array_map(
			fn( $p ) => array(
				'id'       => $p->ID,
				'name'     => $p->post_title,
				'duration' => (int) get_post_meta( $p->ID, 'bookwell_duration', true ) ? (int) get_post_meta( $p->ID, 'bookwell_duration', true ) : 30,
				'price'    => (int) get_post_meta( $p->ID, 'bookwell_price', true ),
			),
			$posts
		);
	}
}
