<?php
/** Editable product landing pages and their presentation.
 *
 * @package BookwellMarketing
 */

namespace Bookwell\Marketing;

defined( 'ABSPATH' ) || exit;
/** Upgrade only explicitly managed marketing homes, with original content backups.
 *
 * @throws \RuntimeException If managed pages or their sources are missing.
 */
function install_home_design(): void {
	if ( '1' === get_option( 'bookwell_home_design_version' ) ) {
		return;
	}
	foreach ( array(
		'platform' => 'en',
		'ar'       => 'ar',
	) as $slug => $language ) {
		$page = get_page_by_path( $slug );
		if ( ! $page || '1' !== get_post_meta( $page->ID, '_bookwell_marketing_migration', true ) ) {
			throw new \RuntimeException( 'Expected managed Bookwell home page: ' . esc_html( $slug ) );
		}
		add_post_meta( $page->ID, '_bookwell_home_before_design', $page->post_content, true );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fixed local editable block source.
		$content = file_get_contents( __DIR__ . '/content/home-' . $language . '.html' );
		if ( false === $content || ! str_contains( $content, 'bw-landing' ) ) {
			throw new \RuntimeException( 'Landing page source is missing.' );
		}
		$result = wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => wp_slash( $content ),
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			throw new \RuntimeException( 'Landing page update failed.' );
		}
	}
	update_option( 'bookwell_home_design_version', '1', false );
}
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( get_option( 'bookwell_saas_enabled' ) ) {
			wp_enqueue_style( 'bookwell-marketing-design', plugins_url( 'content/marketing.css', __FILE__ ), array(), (string) filemtime( __DIR__ . '/content/marketing.css' ) );
		}
	}
);
add_filter(
	'render_block_core/post-title',
	static function ( $html ) {
		return '1' === get_option( 'bookwell_home_design_version' ) && ( is_front_page() || is_page( 'ar' ) ) ? '' : $html;
	}
);
add_filter(
	'render_block_core/button',
	static function ( $html, $block ) {
		if ( 'bw-header-open' === ( $block['attrs']['className'] ?? '' ) && function_exists( __NAMESPACE__ . '\\arabic' ) && arabic() ) {
			return str_replace( array( 'href="/app/"', 'Open app' ), array( 'href="/ar/app/"', 'افتح التطبيق' ), $html );
		}
		return $html;
	},
	10,
	2
);
