<?php
/** Private app shell, separate from editable WordPress marketing pages.
 *
 * @package BookwellClinic
 */

namespace Bookwell\Clinic;

// phpcs:disable WordPress.WP.EnqueuedResources -- isolated private shell deliberately excludes public theme analytics and directly loads its fixed scoped assets.

defined( 'ABSPATH' ) || exit;
add_action(
	'template_redirect',
	static function () {
		$path = wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), PHP_URL_PATH );
		if ( ! in_array( $path, array( '/app', '/app/', '/ar/app', '/ar/app/' ), true ) ) {
			return; }
		$arabic = str_starts_with( $path, '/ar/' );
		status_header( 200 );
		nocache_headers();
		header( 'Cache-Control: private, no-store, max-age=0', true );
		header( 'X-Robots-Tag: noindex, nofollow', true );
		header( 'Permissions-Policy: camera=(self), microphone=(self), geolocation=()', true );
		header( 'Referrer-Policy: no-referrer', true );
		header( 'X-Content-Type-Options: nosniff', true );
		header( "Content-Security-Policy: default-src 'self'; script-src 'self' https://www.gstatic.com https://apis.google.com; connect-src 'self' https://*.googleapis.com https://*.firebaseapp.com https://securetoken.googleapis.com; frame-src https://bookwell-77703.firebaseapp.com https://accounts.google.com; style-src 'self'; img-src 'self' data:; font-src 'self'; media-src 'self' blob:; base-uri 'none'; form-action 'self'; frame-ancestors 'none'", true );
		$assets     = plugins_url( 'assets/', BOOKWELL_CLINIC_FILE );
		$app_script = add_query_arg( 'ver', (string) filemtime( __DIR__ . '/assets/app.js' ), $assets . 'app.js' );
		$app_style  = add_query_arg( 'ver', (string) filemtime( __DIR__ . '/assets/app.css' ), $assets . 'app.css' );
		$config     = array(
			'features'             => array( 'video' => class_exists( Calls::class ) ),
			'accountDeletionAsset' => add_query_arg( 'ver', (string) filemtime( __DIR__ . '/assets/account-deletion.js' ), plugins_url( 'assets/account-deletion.js', BOOKWELL_CLINIC_FILE ) ),
			'api'                  => rest_url( 'bookwell-clinic/v1/' ),
			'language'             => $arabic ? 'ar' : 'en',
			'home'                 => home_url( '/' ),
		);
		?><!doctype html>
<html lang="<?php echo $arabic ? 'ar' : 'en'; ?>" dir="<?php echo $arabic ? 'rtl' : 'ltr'; ?>">
<head>
		<?php
		if ( function_exists( 'Bookwell\Pwa\head' ) ) {
			\Bookwell\Pwa\head(); }
		?>
	<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#176b64"><title><?php echo $arabic ? 'بوكوِل — عيادتك' : 'Bookwell — Your clinic'; ?></title><link rel="icon" href="<?php echo esc_url( get_theme_file_uri( 'assets/bookwell-mark.svg' ) ); ?>"><link rel="stylesheet" href="<?php echo esc_url( $app_style ); ?>"></head>
<body><header class="app-header"><a class="brand" href="<?php echo esc_url( home_url( $arabic ? '/ar/' : '/' ) ); ?>"><img width="36" height="36" alt="" src="<?php echo esc_url( get_theme_file_uri( 'assets/bookwell-mark.svg' ) ); ?>">Bookwell</a><nav aria-label="<?php echo $arabic ? 'التنقل' : 'Navigation'; ?>"><a id="language" lang="<?php echo $arabic ? 'en' : 'ar'; ?>" href="<?php echo esc_url( home_url( $arabic ? '/app/' : '/ar/app/' ) ); ?>"><?php echo $arabic ? 'English' : 'العربية'; ?></a><button id="signout" hidden><?php echo $arabic ? 'خروج' : 'Sign out'; ?></button></nav></header>
<main id="app" class="app-main"><section class="card"><p class="eyebrow"><?php echo $arabic ? 'عيادة متصلة، يوم أكثر هدوءًا' : 'A connected clinic. A calmer day.'; ?></p><h1><?php echo $arabic ? 'كل ما تحتاجه عيادتك، في مكان واحد' : 'Your clinic, together in one place'; ?></h1><p><?php echo $arabic ? 'أنشئ عيادتك أو افتح دعوة عيادتك لحجز موعد ومتابعة دورك.' : 'Create your clinic, or open your clinic’s invitation to book and follow your turn.'; ?></p><button id="signin" disabled><?php echo $arabic ? 'المتابعة باستخدام Google' : 'Continue with Google'; ?></button><p class="muted"><?php echo $arabic ? 'حساب مجاني. بريدك لتسجيل الدخول وإدارة حسابك؛ ليس اشتراكًا تسويقيًا.' : 'Free account. Your email is used for sign-in and your account; this does not subscribe you to marketing.'; ?></p><noscript><?php echo $arabic ? 'فعّل JavaScript لاستخدام العيادة.' : 'Enable JavaScript to use the clinic app.'; ?></noscript></section></main>
<p id="notice" role="status" aria-live="polite" class="notice" hidden></p>
<footer class="app-footer"><a href="<?php echo esc_url( home_url( $arabic ? '/ar/privacy/' : '/privacy/' ) ); ?>"><?php echo $arabic ? 'الخصوصية' : 'Privacy'; ?></a><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php echo $arabic ? 'تواصل مع علاء الدين' : 'Contact Aladdin'; ?></a><span><?php echo $arabic ? 'ليست خدمة طوارئ.' : 'Not an emergency service.'; ?></span></footer>
		<?php
		if ( class_exists( \Bookwell\Usage\Plugin::class ) ) :
			?>
			<script defer src="<?php echo esc_url( add_query_arg( 'ver', (string) filemtime( WP_PLUGIN_DIR . '/bookwell-usage/assets/usage.js' ), plugins_url( 'assets/usage.js', WP_PLUGIN_DIR . '/bookwell-usage/bookwell-usage.php' ) ) ); ?>"></script><?php endif; ?>
<script type="application/json" id="bookwell-config"><?php echo wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?></script><script type="module" src="<?php echo esc_url( $app_script ); ?>"></script></body></html>
		<?php
		exit;
	},
	99
);
