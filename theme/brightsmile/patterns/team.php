<?php
/**
 * Title: Team
 * Slug: brightsmile/team
 * Categories: brightsmile, team
 * Description: Team cards with illustrated initials (no photos).
 *
 * @package BrightSmile
 */

$brightsmile_team = array(
	array( 'SN', 'Dr. Sara Nolan', 'Lead dentist', 'Twelve years of gentle, preventive dentistry. Loves a good before-and-after.', '#0E5E6F' ),
	array( 'JP', 'Dr. James Park', 'Cosmetic dentist', 'Whitening and smile makeovers that still look like you.', '#3AB4A0' ),
	array( 'LA', 'Lina Aziz', 'Dental hygienist', 'Makes cleanings painless and flossing tips memorable.', '#C27B5B' ),
	array( 'TM', 'Tom Meyer', 'Patient coordinator', 'Answers every question and keeps the diary running on time.', '#4A5D63' ),
);
?>
<!-- wp:group {"align":"full","backgroundColor":"surface","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"1180px"}} -->
<div class="wp-block-group alignfull has-surface-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:paragraph {"className":"bs-eyebrow"} --><p class="bs-eyebrow"><?php esc_html_e( 'Meet the team', 'brightsmile' ); ?></p><!-- /wp:paragraph -->
<!-- wp:heading {"style":{"spacing":{"margin":{"bottom":"var:preset|spacing|50"}}}} --><h2 class="wp-block-heading" style="margin-bottom:var(--wp--preset--spacing--50)"><?php esc_html_e( 'Friendly faces, steady hands', 'brightsmile' ); ?></h2><!-- /wp:heading -->
<!-- wp:group {"className":"bs-team","layout":{"type":"grid","minimumColumnWidth":"14rem"}} -->
<div class="wp-block-group bs-team">
<?php foreach ( $brightsmile_team as $brightsmile_person ) : ?>
<!-- wp:group {"className":"bs-person","layout":{"type":"constrained"}} -->
<div class="wp-block-group bs-person">
<!-- wp:html --><div class="bs-avatar" style="--bs-avatar:<?php echo esc_attr( $brightsmile_person[4] ); ?>" aria-hidden="true"><?php echo esc_html( $brightsmile_person[0] ); ?></div><!-- /wp:html -->
<!-- wp:heading {"level":3} --><h3 class="wp-block-heading"><?php echo esc_html( $brightsmile_person[1] ); ?></h3><!-- /wp:heading -->
<!-- wp:paragraph {"className":"bs-role"} --><p class="bs-role"><?php echo esc_html( $brightsmile_person[2] ); ?></p><!-- /wp:paragraph -->
<!-- wp:paragraph {"textColor":"muted","fontSize":"small"} --><p class="has-muted-color has-text-color has-small-font-size"><?php echo esc_html( $brightsmile_person[3] ); ?></p><!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<?php endforeach; ?>
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->
