<?php
/**
 * Plugin Name: Bookwell platform marketing
 * Description: Public bilingual platform identity, separate from private clinic records.
 * Version: 0.1.0
 *
 * @package BookwellMarketing
 */

namespace Bookwell\Marketing;

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/setup.php';
if ( ! get_option( 'bookwell_saas_enabled' ) ) {
	return;
}
define( 'BOOKWELL_MARKETING_ACTIVE', true );
/** Current public language. */
function arabic(): bool {
	return str_starts_with( wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_PATH ), '/ar' );
}
add_filter( 'language_attributes', static fn()=>arabic() ? 'lang="ar" dir="rtl"' : 'lang="en" dir="ltr"' );
add_filter(
	'document_title_parts',
	static function ( $parts ) {
		if ( is_front_page() || is_page( 'ar' ) ) {
			$parts['title'] = arabic() ? 'بوكوِل — منصة إدارة العيادات' : 'Bookwell — Clinic management platform';
			unset( $parts['tagline'] );
		}return $parts;
	}
);
add_action(
	'wp_head',
	static function () {
		$description = arabic() ? 'منصة مجانية للعيادات: حسابات الفريق وحجز المرضى وتأكيد الوصول ومتابعة الدور. من أحمد علاء الدين.' : 'A free clinic platform for dentists, receptionists and patients: booking, confirmed arrival and private queues. Built by Ahmed Aladdin.';
		$url         = is_front_page() ? home_url( '/' ) : get_permalink();
		foreach ( array(
			'description'     => $description,
			'og:title'        => wp_get_document_title(),
			'og:description'  => $description,
			'og:type'         => 'website',
			'og:url'          => $url,
			'og:image'        => add_query_arg( 'ver', (string) filemtime( get_theme_file_path( 'assets/og.jpg' ) ), get_theme_file_uri( 'assets/og.jpg' ) ),
			'og:image:width'  => '1200',
			'og:image:height' => '630',
			'og:image:alt'    => 'Bookwell clinic management by Ahmed Aladdin',
			'twitter:card'    => 'summary_large_image',
			'twitter:image'   => add_query_arg( 'ver', (string) filemtime( get_theme_file_path( 'assets/og.jpg' ) ), get_theme_file_uri( 'assets/og.jpg' ) ),
		) as $key => $value ) {
			printf( '<meta %s="%s" content="%s">' . "\n", str_starts_with( $key, 'og:' ) ? 'property' : 'name', esc_attr( $key ), esc_attr( $value ) );
		}
		printf( '<link rel="canonical" href="%s"><link rel="icon" type="image/svg+xml" href="%s"><link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $url ), esc_url( get_theme_file_uri( 'assets/favicon.svg' ) ), esc_url( get_theme_file_uri( 'assets/apple-touch-icon.png' ) ) );
		if ( is_front_page() || is_page( 'ar' ) ) {
			printf( '<link rel="alternate" hreflang="en" href="%s"><link rel="alternate" hreflang="ar" href="%s"><link rel="alternate" hreflang="x-default" href="%s">', esc_url( home_url( '/' ) ), esc_url( home_url( '/ar/' ) ), esc_url( home_url( '/' ) ) );
			$graph = array(
				'@context'            => 'https://schema.org',
				'@type'               => 'SoftwareApplication',
				'name'                => 'Bookwell',
				'applicationCategory' => 'BusinessApplication',
				'operatingSystem'     => 'Web, Android, iOS web app',
				'url'                 => home_url( '/' ),
				'description'         => $description,
				'offers'              => array(
					'@type'         => 'Offer',
					'price'         => '0',
					'priceCurrency' => 'USD',
				),
				'author'              => array(
					'@type' => 'Person',
					'name'  => 'Ahmed Aladdin',
					'url'   => 'https://aladdinpop.com/',
				),
			);
			echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . '</script>';
		}
	},
	5
);
add_filter(
	'render_block_core/navigation-link',
	static function ( $html, $block ) {
		if ( ! arabic() ) {
			return $html; }
		$labels = array(
			'Get the app'     => 'استخدم التطبيق',
			'Platform'        => 'المنصة',
			'Contact Aladdin' => 'تواصل مع علاء الدين',
			'Open app'        => 'افتح التطبيق',
			'العربية'         => 'English',
		);
		$label  = $block['attrs']['label'] ?? '';
		if ( isset( $labels[ $label ] ) ) {
			$html = str_replace( $label, $labels[ $label ], $html ); }
		$urls = array(
			'/'           => '/ar/',
			'/ar/'        => '/',
			'/app/'       => '/ar/app/',
			'/downloads/' => '/ar/downloads/',
		);
		$url  = $block['attrs']['url'] ?? '';
		if ( isset( $urls[ $url ] ) ) {
			$html = str_replace( 'href="' . $url . '"', 'href="' . $urls[ $url ] . '"', $html ); }
		return $html;
	},
	10,
	2
);
// WordPress discovers front-page templates through both individual and list queries.
/** Replace demo patterns with editable platform page content.
 *
 * @param \WP_Block_Template|null $template Resolved theme template.
 * @return \WP_Block_Template|null
 */
function platform_template( $template ) {
	if ( $template && 'front-page' === $template->slug && 'wp_template' === $template->type ) {
		$template = clone $template;
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Fixed local theme file.
		$template->content = file_get_contents( get_theme_file_path( 'templates/platform.html' ) );
	}
	return $template;
}
add_filter( 'get_block_template', __NAMESPACE__ . '\\platform_template' );
add_filter( 'get_block_file_template', __NAMESPACE__ . '\\platform_template' );
add_filter( 'get_block_templates', static fn( $templates )=>array_map( __NAMESPACE__ . '\\platform_template', $templates ) );
remove_action( 'wp_head', 'rel_canonical' );
