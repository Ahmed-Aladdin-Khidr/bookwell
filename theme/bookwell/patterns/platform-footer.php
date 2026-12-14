<?php
/**
 * Title: Platform footer
 * Slug: bookwell/platform-footer
 * Inserter: no
 *
 * @package BookwellPlatform
 */

defined( 'ABSPATH' ) || exit;
$bookwell_ar = 'ar' === get_locale();
?>
<!-- wp:group {"backgroundColor":"primary-dark","textColor":"accent-soft","style":{"elements":{"link":{"color":{"text":"var:preset|color|accent-soft"}}},"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group has-accent-soft-color has-primary-dark-background-color has-text-color has-background has-link-color" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">
<!-- wp:paragraph --><p>
<?php
/* translators: %s: linked name of Bookwell's developer. */
echo wp_kses_post( sprintf( __( 'Bookwell · Built by %s', 'bookwell-platform' ), '<a href="https://aladdinpop.com/">Ahmed Aladdin</a>' ) );
?>
· <a href="https://www.linkedin.com/in/ahmed-aladdin-3b52a81ab/">LinkedIn</a></p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><a href="<?php echo esc_url( $bookwell_ar ? '/ar/privacy/' : '/privacy/' ); ?>"><?php esc_html_e( 'Privacy', 'bookwell-platform' ); ?></a> · <a href="<?php echo esc_url( 'https://app.bookwell.aladdinpop.com' . ( $bookwell_ar ? '/ar/app/' : '/app/' ) ); ?>"><?php esc_html_e( 'Open app', 'bookwell-platform' ); ?></a> · <a class="bw-facebook-link" href="https://www.facebook.com/bookwellclinicplatform/">Facebook</a></p><!-- /wp:paragraph -->
</div><!-- /wp:group -->
