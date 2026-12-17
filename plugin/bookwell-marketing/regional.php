<?php
/** Regional search identity and editable country guides.
 *
 * @package BookwellMarketing
 */

namespace Bookwell\Marketing;

defined( 'ABSPATH' ) || exit;
/** Page-specific search context; country targeting is not an office-location claim.
 *
 * @return array|null
 */
function regional_context(): ?array {
	if ( is_page( array( 'egypt', 'ar/egypt' ) ) ) {
		return array(
			'title'       => __( 'Bookwell in Egypt | AI-assisted clinic booking in Arabic and English', 'bookwell-marketing' ),
			'description' => __( 'Explore Bookwell by Ahmed Aladdin for clinic teams in Egypt: AI-assisted Arabic and English appointment booking, reception check-in and private queues, using your clinic time zone.', 'bookwell-marketing' ),
			'pair'        => array( '/egypt/', '/ar/egypt/' ),
			'country'     => 'Egypt',
		);
	}
	if ( is_page( array( 'saudi-arabia', 'ar/saudi-arabia' ) ) ) {
		return array(
			'title'       => __( 'Bookwell in Saudi Arabia | AI-assisted clinic booking in Arabic and English', 'bookwell-marketing' ),
			'description' => __( 'Explore Bookwell by Ahmed Aladdin for clinic teams in Saudi Arabia: AI-assisted Arabic and English booking, reception check-in and private queues, with clinic time-zone settings.', 'bookwell-marketing' ),
			'pair'        => array( '/saudi-arabia/', '/ar/saudi-arabia/' ),
			'country'     => 'Saudi Arabia',
		);
	}
	return null;
}
/** Seed only new managed guides and append backed-up home links once.
 *
 * @throws \RuntimeException When an existing editorial page conflicts with a new path.
 */
function install_regional_pages(): void {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fixed owned editorial manifest.
	$manifest = json_decode( file_get_contents( __DIR__ . '/content/regions.json' ), true );
	$arabic   = get_page_by_path( 'ar' );
	if ( ! is_array( $manifest ) || ! $arabic ) {
		throw new \RuntimeException( 'Expected bilingual marketing pages.' );
	}
	foreach ( $manifest as $region ) {
		foreach ( array( 'en', 'ar' ) as $language ) {
			$path     = ( 'ar' === $language ? 'ar/' : '' ) . $region['slug'];
			$existing = get_page_by_path( $path );
			if ( $existing ) {
				if ( '1' !== get_post_meta( $existing->ID, '_bookwell_regional_marketing', true ) ) {
					throw new \RuntimeException( 'Review existing regional page before setup: ' . esc_html( $path ) );
				}
				continue;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Slug/language from fixed owned manifest.
			$content = file_get_contents( __DIR__ . '/content/region-' . $region['slug'] . '-' . $language . '.html' );
			$id      = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_name'    => $region['slug'],
					'post_title'   => $region[ $language ],
					'post_parent'  => 'ar' === $language ? $arabic->ID : 0,
					'post_content' => wp_slash( $content ),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				throw new \RuntimeException( 'Regional page creation failed.' );
			}
			update_post_meta( $id, '_bookwell_regional_marketing', '1' );
			update_post_meta( $id, '_wp_page_template', 'platform' );
		}
	}
	foreach ( array(
		'platform' => 'en',
		'ar'       => 'ar',
	) as $slug => $language ) {
		$page = get_page_by_path( $slug );
		if ( ! $page || '1' !== get_post_meta( $page->ID, '_bookwell_marketing_migration', true ) ) {
			throw new \RuntimeException( 'Managed marketing home required.' );
		}
		if ( str_contains( $page->post_content, '<!-- bookwell-regional-links-v1 -->' ) ) {
			continue;
		}
		add_post_meta( $page->ID, '_bookwell_home_before_regional_v1', $page->post_content, true );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fixed editorial block source.
		$links  = file_get_contents( __DIR__ . '/content/region-links-' . $language . '.html' );
		$result = wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => wp_slash( $page->post_content . "\n" . $links ),
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			throw new \RuntimeException( 'Regional home links update failed.' );
		}
	}
}
