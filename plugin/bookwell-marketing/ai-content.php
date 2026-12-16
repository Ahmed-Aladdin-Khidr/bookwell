<?php
/** Explicit backed-up migration of managed AI release content.
 *
 * @package BookwellMarketing
 */

namespace Bookwell\Marketing;

defined( 'ABSPATH' ) || exit;
/** Apply the accepted release copy once; later runs preserve editorial changes.
 *
 * @throws \RuntimeException If a managed source or update is unavailable.
 */
function install_ai_content(): void {
	if ( '1' === get_option( 'bookwell_ai_content_version' ) ) {
		return;
	}
	$titles = editorial_titles();
	$pages  = array(
		'privacy'         => array( 'privacy-ai-en.html', false, '_bookwell_marketing_migration' ),
		'ar/privacy'      => array( 'privacy-ai-ar.html', false, '_bookwell_marketing_migration' ),
		'contact'         => array( 'contact-ai-en.html', false, '_bookwell_marketing_migration' ),
		'ar/contact'      => array( 'contact-ai-ar.html', false, '_bookwell_marketing_migration' ),
		'egypt'           => array( 'region-egypt-en.html', true, '_bookwell_regional_marketing' ),
		'ar/egypt'        => array( 'region-egypt-ar.html', true, '_bookwell_regional_marketing' ),
		'saudi-arabia'    => array( 'region-saudi-arabia-en.html', true, '_bookwell_regional_marketing' ),
		'ar/saudi-arabia' => array( 'region-saudi-arabia-ar.html', true, '_bookwell_regional_marketing' ),
	);
	foreach ( $pages as $path => $configuration ) {
		$page = get_page_by_path( $path );
		if ( ! $page && 'ar/contact' === $path ) {
			$parent = get_page_by_path( 'ar' );
			if ( ! $parent ) {
				throw new \RuntimeException( 'Arabic marketing home is missing.' );
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_name'    => 'contact',
					'post_parent'  => $parent->ID,
					'post_title'   => $titles['contactAr'],
					'post_content' => '',
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				throw new \RuntimeException( 'Arabic contact page could not be created.' );
			}
			update_post_meta( $id, '_bookwell_marketing_migration', '1' );
			update_post_meta( $id, '_wp_page_template', 'platform' );
			$page = get_post( $id );
		}
		if ( ! $page || '1' !== get_post_meta( $page->ID, $configuration[2], true ) ) {
			throw new \RuntimeException( 'Expected managed Bookwell release page: ' . esc_html( $path ) );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fixed owned editorial source, not a user-supplied path.
		$copy = file_get_contents( __DIR__ . '/content/' . $configuration[0] );
		if ( false === $copy || '' === trim( $copy ) ) {
			throw new \RuntimeException( 'AI release copy is missing.' );
		}
		add_post_meta( $page->ID, '_bookwell_before_ai_content_v1', $page->post_content, true );
		$content = $configuration[1] ? $copy : $page->post_content . "\n" . $copy;
		// A failed multi-page attempt can resume without appending duplicate content.
		if ( ! $configuration[1] && str_contains( $page->post_content, $copy ) ) {
			continue;
		}
		$result = wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => wp_slash( $content ),
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			throw new \RuntimeException( 'AI release page update failed.' );
		}
	}
	update_option( 'blogdescription', 'Easy booking with AI.' );
	update_option( 'bookwell_ai_content_version', '1', false );
}
