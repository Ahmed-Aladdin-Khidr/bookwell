<?php
/**
 * Public metadata policy.
 *
 * @package BookwellDownloads
 */

namespace Bookwell\Downloads;

defined( 'ABSPATH' ) || defined( 'BOOKWELL_TESTS' ) || exit;
/** Only verified Bookwell release assets can be advertised. */
final class Release {
	const CERTIFICATE = '54822e0f8ea204952800456f60cb4688c0ba2756864ba18ad95ae3249ae680a9';
	/** Validate the complete public download identity.
	 *
	 * @param array $data Public release manifest.
	 */
	public static function valid( array $data ): bool {
		$android = $data['android'] ?? array();
		if ( 1 !== ( $data['schema'] ?? null ) || ! is_string( $data['version'] ?? null ) || ! preg_match( '/^\d+\.\d+\.\d+$/', $data['version'] ) || ! is_string( $data['commit'] ?? null ) || ! preg_match( '/^[a-f0-9]{40}$/', $data['commit'] ) ) {
			return false; }
		$url = 'https://github.com/Ahmed-Aladdin-Khidr/bookwell-app/releases/download/app-' . $data['version'] . '-' . substr( $data['commit'], 0, 12 ) . '/bookwell-android.apk';
		return ( $android['url'] ?? '' ) === $url && ( $android['certificateSha256'] ?? '' ) === self::CERTIFICATE && is_string( $android['sha256'] ?? null ) && 1 === preg_match( '/^[a-f0-9]{64}$/', $android['sha256'] ) && is_int( $android['versionCode'] ?? null ) && $android['versionCode'] > 0 && $android['versionCode'] <= 2100000000 && is_int( $android['bytes'] ?? null ) && $android['bytes'] >= 1000000 && $android['bytes'] <= 150000000 && is_int( $android['minSdk'] ?? null ) && $android['minSdk'] >= 24 && $android['minSdk'] <= 40;
	}
}
