<?php
/**
 * Public clinic campaign URL policy.
 *
 * @package BookwellDownloads
 */

namespace Bookwell\Downloads;

defined( 'ABSPATH' ) || defined( 'BOOKWELL_TESTS' ) || exit;
/** Bound campaign destinations to public clinic routes and the release identity. */
final class Campaign_Link {
	const HOST     = 'bookwell.aladdinpop.com';
	const APP_HOST = 'app.bookwell.aladdinpop.com';
	const PACKAGE  = 'com.aladdinpop.bookwell';
	/**
	 * Validate a public clinic slug.
	 *
	 * @param string $slug Public slug.
	 */
	public static function valid_slug( string $slug ): bool {
		return 1 === preg_match( '/^clinic-[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $slug );
	}
	/**
	 * Parse a path without granting redirect or action authority.
	 *
	 * @param string $path Request path.
	 */
	public static function parse( string $path ): ?array {
		if ( strlen( $path ) > 160 || ! preg_match( '#^/(ar/)?go/(clinic-[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})/?$#D', $path, $match ) ) {
			return null;
		}
		return array(
			'slug'     => $match[2],
			'language' => empty( $match[1] ) ? 'en' : 'ar',
		);
	}
	/**
	 * Reject unsupported public link inputs.
	 *
	 * @param string $slug Public slug.
	 * @param string $language Requested language.
	 * @throws \InvalidArgumentException Unsupported destination.
	 */
	private static function guard( string $slug, string $language ): void {
		if ( ! self::valid_slug( $slug ) || ! in_array( $language, array( 'en', 'ar' ), true ) ) {
			throw new \InvalidArgumentException( 'invalid_public_clinic_link' );
		}
	}
	/**
	 * Build the verified-link destination.
	 *
	 * @param string $slug Public slug.
	 * @param string $language Requested language.
	 */
	public static function campaign_url( string $slug, string $language ): string {
		self::guard( $slug, $language );
		return 'https://' . self::HOST . ( 'ar' === $language ? '/ar' : '' ) . '/go/' . $slug . '/';
	}
	/**
	 * Preserve the clinic on the download fallback.
	 *
	 * @param string $slug Public slug.
	 * @param string $language Requested language.
	 */
	public static function download_path( string $slug, string $language ): string {
		self::guard( $slug, $language );
		return ( 'ar' === $language ? '/ar' : '' ) . '/downloads/?clinic=' . rawurlencode( $slug );
	}
	/**
	 * Build the maintained public web clinic route.
	 *
	 * @param string $slug Public slug.
	 * @param string $language Requested language.
	 */
	public static function web_url( string $slug, string $language ): string {
		self::guard( $slug, $language );
		return 'https://' . self::APP_HOST . ( 'ar' === $language ? '/ar' : '' ) . '/app/clinics/' . $slug . '/';
	}
	/**
	 * Build an explicit Android continuation with a fixed safe fallback.
	 *
	 * @param string $slug Public slug.
	 * @param string $language Requested language.
	 */
	public static function android_intent( string $slug, string $language ): string {
		$url      = self::campaign_url( $slug, $language );
		$fallback = 'https://' . self::HOST . self::download_path( $slug, $language );
		return 'intent://' . substr( $url, 8 ) . '#Intent;scheme=https;package=' . self::PACKAGE . ';S.browser_fallback_url=' . rawurlencode( $fallback ) . ';end';
	}
	/**
	 * Associate only the published package and production signing identity.
	 */
	public static function asset_links(): array {
		return array(
			array(
				'relation' => array( 'delegate_permission/common.handle_all_urls' ),
				'target'   => array(
					'namespace'                => 'android_app',
					'package_name'             => self::PACKAGE,
					'sha256_cert_fingerprints' => array( implode( ':', str_split( strtoupper( Release::CERTIFICATE ), 2 ) ) ),
				),
			),
		);
	}
}
