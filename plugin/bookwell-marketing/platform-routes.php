<?php
/** Retire public demo entry points only after the accepted SaaS migration.
 *
 * @package BookwellMarketing
 */

namespace Bookwell\Marketing;

defined( 'ABSPATH' ) || exit;
add_action(
	'template_redirect',
	static function () {
		$path = untrailingslashit( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_PATH ) );
		$base = untrailingslashit( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?? '' );
		if ( is_page( 'book' ) || $base . '/book' === $path ) {
			wp_safe_redirect( home_url( '/app/' ), 301 );
			exit;
		}
		if ( in_array( $path, array( $base . '/home', $base . '/about', $base . '/services' ), true ) || is_page( array( 'home', 'about', 'services' ) ) || is_singular( 'bookwell_service' ) || is_post_type_archive( 'bookwell_service' ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);
add_filter(
	'rest_pre_dispatch',
	static function ( $result, $server, $request ) {
		if ( preg_match( '#^/bookwell/v1(?:/|$)#', $request->get_route() ) ) {
			return new \WP_Error( 'bookwell_demo_retired', 'The old demonstration API is retired. Open the Bookwell app to book with your clinic.', array( 'status' => 410 ) );
		}
		return $result;
	},
	10,
	3
);
add_filter(
	'wp_sitemaps_post_types',
	static function ( $types ) {
		unset( $types['bookwell_service'] );
		return $types;
	}
);
add_filter(
	'wp_sitemaps_posts_query_args',
	static function ( $args, $type ) {
		if ( 'page' === $type ) {
			foreach ( array( 'home', 'about', 'services', 'book' ) as $slug ) {
				$page = get_page_by_path( $slug );
				if ( $page ) {
					$args['post__not_in'][] = $page->ID;
				}
			}
		}
		return $args;
	},
	10,
	2
);
