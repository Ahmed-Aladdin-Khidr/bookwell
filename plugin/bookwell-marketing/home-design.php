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
	if ( '2' === get_option( 'bookwell_home_design_version' ) && 'bookwell' === get_stylesheet() ) {
		return;
	}
	if ( ! wp_get_theme( 'bookwell' )->exists() ) {
		throw new \RuntimeException( 'Bookwell platform theme is missing.' );
	}
	add_option( 'bookwell_previous_theme', get_stylesheet(), '', false );
	switch_theme( 'bookwell' );
	foreach ( array(
		'platform' => 'en',
		'ar'       => 'ar',
	) as $slug => $language ) {
		$page = get_page_by_path( $slug );
		if ( ! $page || '1' !== get_post_meta( $page->ID, '_bookwell_marketing_migration', true ) ) {
			throw new \RuntimeException( 'Expected managed Bookwell home page: ' . esc_html( $slug ) );
		}
		add_post_meta( $page->ID, '_bookwell_home_before_design_2', $page->post_content, true );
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
	install_site_icon();
	update_option( 'bookwell_home_design_version', '2', false );
}
/** Install the neutral platform icon with the previous Site Icon preserved.
 *
 * @throws \RuntimeException If icon upload or attachment creation fails.
 */
function install_site_icon(): void {
	$id = (int) get_option( 'bookwell_icon_attachment', 0 );
	if ( ! $id || ! get_post( $id ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fixed owned logo asset.
		$bytes = file_get_contents( get_theme_file_path( 'assets/bookwell-icon-512.png' ) );
		if ( false === $bytes ) {
			throw new \RuntimeException( 'Bookwell icon source unavailable.' );
		}
		$upload = wp_upload_bits( 'bookwell-platform-icon.png', null, $bytes );
		if ( $upload['error'] ) {
			throw new \RuntimeException( 'Bookwell icon upload failed.' );
		}
		$id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/png',
				'post_title'     => 'Bookwell platform icon',
				'post_status'    => 'inherit',
			),
			$upload['file'],
			0,
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $upload['file'] );
			throw new \RuntimeException( 'Bookwell icon attachment failed.' );
		}
		wp_update_attachment_metadata(
			$id,
			array(
				'width'  => 512,
				'height' => 512,
			)
		);
		update_option( 'bookwell_icon_attachment', $id, false );
	}
	add_option( 'bookwell_previous_site_icon', (int) get_option( 'site_icon', 0 ), '', false );
	update_option( 'site_icon', $id );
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
		return in_array( get_option( 'bookwell_home_design_version' ), array( '1', '2' ), true ) && ( is_front_page() || is_page( 'ar' ) ) ? '' : $html;
	}
);
add_filter(
	'render_block_core/button',
	static function ( $html, $block ) {
		if ( 'bw-header-open' === ( $block['attrs']['className'] ?? '' ) && function_exists( __NAMESPACE__ . '\\arabic' ) && arabic() ) {
			return str_replace( array( 'href="/app/"', 'Open app' ), array( 'href="/ar/app/"', esc_html__( 'Open app', 'bookwell-marketing' ) ), $html );
		}
		return $html;
	},
	10,
	2
);
