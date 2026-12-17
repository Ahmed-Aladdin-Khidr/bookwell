<?php
/**
 * Plugin Name: Bookwell platform marketing
 * Description: Public bilingual platform identity, separate from private clinic records.
 * Version: 0.1.0
 * Text Domain: bookwell-marketing
 * Domain Path: /languages
 *
 * @package BookwellMarketing
 */

namespace Bookwell\Marketing;

defined( 'ABSPATH' ) || exit;
add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'bookwell-marketing', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
);
require_once __DIR__ . '/setup.php';
require_once __DIR__ . '/studio-restoration.php';
require_once __DIR__ . '/home-design.php';
require_once __DIR__ . '/regional.php';
require_once __DIR__ . '/ai-content.php';
if ( ! get_option( 'bookwell_saas_enabled' ) ) {
	return;
}
define( 'BOOKWELL_MARKETING_ACTIVE', true );
require_once __DIR__ . '/class-crawler-robots.php';
add_filter( 'robots_txt', array( __NAMESPACE__ . '\\CrawlerRobots', 'extend' ), 20, 2 );
require_once __DIR__ . '/platform-routes.php';
/** Current public language. */
function arabic(): bool {
	return 'ar' === get_locale();
}
add_filter(
	'document_title_parts',
	static function ( $parts ) {
		if ( is_front_page() || is_page( 'ar' ) ) {
			$parts['title'] = __( 'Bookwell AI Assistant | Find your next clinic appointment', 'bookwell-marketing' );
			unset( $parts['tagline'] );
		}
		$region = regional_context();
		if ( $region ) {
			$parts['title'] = $region['title'];
			unset( $parts['tagline'] );
		}
		return $parts;
	}
);
add_action(
	'wp_head',
	static function () {
		$description = __( 'Find your next clinic appointment with Bookwell AI Assistant. Review, edit and accept suggestions in English or Arabic. Book on web, Android or iPhone web app.', 'bookwell-marketing' );
		if ( is_page( array( 'downloads', 'ar/downloads' ) ) ) {
			$description = __( 'Get Bookwell for free: direct signed Android APK downloads and a screenshot guide to installing the iPhone and iPad web app.', 'bookwell-marketing' );
		} elseif ( is_page( array( 'privacy', 'ar/privacy' ) ) ) {
			$description = __( 'How Bookwell handles AI providers, requests, clinic permissions, account records, retention, deletion and optional analytics.', 'bookwell-marketing' );
		} elseif ( is_page( array( 'contact', 'ar/contact' ) ) ) {
			$description = __( 'Contact Ahmed Aladdin about Bookwell, WordPress, mobile apps or your next platform project. Explore the portfolio and send a project enquiry.', 'bookwell-marketing' );
		}
		$region = regional_context();
		if ( $region ) {
			$description = $region['description'];
		}
		$url             = is_front_page() ? home_url( '/' ) : get_permalink();
		$screen_language = is_rtl() ? 'ar' : 'en';
		$preview_image   = get_theme_file_uri( is_rtl() ? 'assets/og-ar.jpg' : 'assets/og.jpg' );
		foreach ( array(
			'description'         => $description,
			'og:title'            => wp_get_document_title(),
			'og:description'      => $description,
			'og:type'             => 'website',
			'og:url'              => $url,
			'og:image'            => $preview_image,
			'og:image:width'      => '1200',
			'og:image:height'     => '630',
			'og:image:alt'        => __( 'Bookwell AI Assistant — editable booking suggestions in English and Arabic', 'bookwell-marketing' ),
			'twitter:title'       => wp_get_document_title(),
			'twitter:description' => $description,
			'twitter:card'        => 'summary_large_image',
			'twitter:image'       => $preview_image,
		) as $key => $value ) {
			printf( '<meta %s="%s" content="%s">' . "\n", str_starts_with( $key, 'og:' ) ? 'property' : 'name', esc_attr( $key ), esc_attr( $value ) );
		}
		printf( '<link rel="canonical" href="%s"><link rel="icon" type="image/svg+xml" href="%s"><link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $url ), esc_url( get_theme_file_uri( 'assets/bookwell-mark.svg' ) ), esc_url( get_theme_file_uri( 'assets/bookwell-apple-touch-icon.png' ) ) );
		$pair = null;
		if ( is_front_page() || is_page( 'ar' ) ) {
			$pair = array( '/', '/ar/' );
		} elseif ( is_page( array( 'downloads', 'ar/downloads' ) ) ) {
			$pair = array( '/downloads/', '/ar/downloads/' );
		} elseif ( is_page( array( 'privacy', 'ar/privacy' ) ) ) {
			$pair = array( '/privacy/', '/ar/privacy/' );
		} elseif ( is_page( array( 'contact', 'ar/contact' ) ) ) {
			$pair = array( '/contact/', '/ar/contact/' );
		}
		if ( $region ) {
			$pair = $region['pair'];
		}
		if ( $pair ) {
			printf( '<link rel="alternate" hreflang="en" href="%s"><link rel="alternate" hreflang="ar" href="%s"><link rel="alternate" hreflang="x-default" href="%s">', esc_url( home_url( $pair[0] ) ), esc_url( home_url( $pair[1] ) ), esc_url( home_url( $pair[0] ) ) );
		}
		if ( is_front_page() || is_page( 'ar' ) || $region ) {
			$graph    = array(
				'@context'            => 'https://schema.org',
				'@type'               => 'SoftwareApplication',
				'name'                => 'Bookwell',
				'alternateName'       => 'Bookwell by Ahmed Aladdin',
				'@id'                 => home_url( '/#software' ),
				'inLanguage'          => array( 'en', 'ar' ),
				'isAccessibleForFree' => true,
				'applicationCategory' => 'BusinessApplication',
				'operatingSystem'     => 'Web, Android, iOS web app',
				'featureList'         => array( __( 'AI-assisted clinic booking with editable suggestions', 'bookwell-marketing' ), __( 'Patient-first access and separate clinic management', 'bookwell-marketing' ), __( 'Provider and privacy disclosure before sending', 'bookwell-marketing' ), __( 'English and Arabic with right-to-left layouts', 'bookwell-marketing' ), __( 'Direct clinic campaign links', 'bookwell-marketing' ) ),
				'url'                 => home_url( '/' ),
				'sameAs'              => array( 'https://www.facebook.com/bookwellclinicplatform/' ),
				'description'         => $description,
				'image'               => $preview_image,
				'screenshot'          => array(
					get_theme_file_uri( 'assets/product/web-ai-home-' . $screen_language . '-1440.webp' ),
					get_theme_file_uri( 'assets/product/native-ai-home-' . $screen_language . '-720.webp' ),
				),
				'offers'              => array(
					'@type'         => 'Offer',
					'price'         => '0',
					'priceCurrency' => 'USD',
				),
				'author'              => array(
					'@type'  => 'Person',
					'@id'    => 'https://aladdinpop.com/#person',
					'name'   => 'Ahmed Aladdin',
					'url'    => 'https://aladdinpop.com/',
					'sameAs' => array(
						'https://github.com/Ahmed-Aladdin-Khidr',
						'https://www.linkedin.com/in/ahmed-aladdin-3b52a81ab',
					),
				),
			);
			$entities = array(
				$graph,
				array(
					'@type'      => 'WebSite',
					'@id'        => home_url( '/#website' ),
					'name'       => 'Bookwell',
					'url'        => home_url( '/' ),
					'inLanguage' => array( 'en', 'ar' ),
				),
			);
			if ( $region ) {
				$entities[] = array(
					'@type'           => 'WebPage',
					'@id'             => $url . '#webpage',
					'url'             => $url,
					'name'            => wp_get_document_title(),
					'inLanguage'      => get_bloginfo( 'language' ),
					'about'           => array( '@id' => home_url( '/#software' ) ),
					'spatialCoverage' => array(
						'@type' => 'Country',
						'name'  => $region['country'],
					),
				);
			}
			$content = get_post_field( 'post_content', get_queried_object_id() );
			if ( preg_match_all( '#<details class="bw-faq-item">\s*<summary>(.*?)</summary>\s*<p>(.*?)</p>\s*</details>#s', $content, $matches, PREG_SET_ORDER ) ) {
				$questions = array();
				foreach ( array_slice( $matches, 0, 20 ) as $match ) {
					$questions[] = array(
						'@type'          => 'Question',
						'name'           => wp_strip_all_tags( $match[1] ),
						'acceptedAnswer' => array(
							'@type' => 'Answer',
							'text'  => wp_strip_all_tags( $match[2] ),
						),
					);
				}
				$entities[] = array(
					'@type'      => 'FAQPage',
					'inLanguage' => arabic() ? 'ar' : 'en',
					'mainEntity' => $questions,
				);
			}
			echo '<script type="application/ld+json">' . wp_json_encode(
				array(
					'@context' => 'https://schema.org',
					'@graph'   => $entities,
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES
			) . '</script>';
		}
	},
	5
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
