<?php
/**
 * Title: Platform header
 * Slug: bookwell/platform-header
 * Inserter: no
 *
 * @package BookwellPlatform
 */

defined( 'ABSPATH' ) || exit;
$bookwell_ar    = 'ar' === get_locale();
$bookwell_links = array(
	array(
		'label' => __( 'How it works', 'bookwell-platform' ),
		'url'   => $bookwell_ar ? '/ar/#workflow' : '/#workflow',
		'kind'  => 'custom',
	),
	array(
		'label' => $bookwell_ar ? 'English' : 'العربية',
		'url'   => $bookwell_ar ? '/' : '/ar/',
		'kind'  => 'custom',
	),
	array(
		'label' => __( 'Get the app', 'bookwell-platform' ),
		'url'   => $bookwell_ar ? '/ar/downloads/' : '/downloads/',
		'kind'  => 'custom',
	),
	array(
		'label' => __( 'Contact Aladdin', 'bookwell-platform' ),
		'url'   => $bookwell_ar ? '/ar/contact/' : '/contact/',
		'kind'  => 'custom',
	),
);

?>
<!-- wp:group {"className":"bw-header","layout":{"type":"constrained","contentSize":"1180px"}} -->
<div class="wp-block-group bw-header"><!-- wp:group {"className":"bw-header-row","layout":{"type":"flex","justifyContent":"space-between","flexWrap":"nowrap"}} --><div class="wp-block-group bw-header-row">
<!-- wp:html --><a class="bw-brand" href="<?php echo esc_url( $bookwell_ar ? '/ar/' : '/' ); ?>" aria-label="Bookwell"><img src="/wp-content/themes/bookwell/assets/bookwell-mark.svg" width="36" height="36" alt=""><span>Bookwell</span></a><!-- /wp:html -->
<!-- wp:group {"className":"bw-header-actions","layout":{"type":"flex","flexWrap":"nowrap"}} --><div class="wp-block-group bw-header-actions">
<!-- wp:navigation {"overlayMenu":"mobile"} -->
<?php
foreach ( $bookwell_links as $bookwell_link ) {
 // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core serializes block attributes safely, including JSON/comment delimiters.
	echo serialize_block(
		array(
			'blockName'    => 'core/navigation-link',
			'attrs'        => $bookwell_link,
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		)
	);
}
?>
<!-- /wp:navigation -->
<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button {"className":"bw-header-open"} --><div class="wp-block-button bw-header-open"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( 'https://app.bookwell.aladdinpop.com' . ( $bookwell_ar ? '/ar/app/' : '/app/' ) ); ?>"><?php esc_html_e( 'Open app', 'bookwell-platform' ); ?></a></div><!-- /wp:button --></div><!-- /wp:buttons -->
</div><!-- /wp:group --></div><!-- /wp:group --></div><!-- /wp:group -->
