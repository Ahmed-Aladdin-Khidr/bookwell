<?php
/**
 * Plugin Name: Aladdin Site Tools
 * Description: Shared, nonblocking developer contact and project discovery for personal WordPress projects.
 * Version: 1.0.1
 * Author: Ahmed Aladdin
 * License: GPL-2.0-or-later
 * Text Domain: aladdin-site-tools
 *
 * @package AladdinSiteTools
 */

defined( 'ABSPATH' ) || exit;
add_action(
	'wp_enqueue_scripts',
	function () {
		$base = plugin_dir_url( __FILE__ ) . 'assets/';
		wp_enqueue_style( 'aladdin-ui-tokens', $base . 'tokens.css', array(), (string) filemtime( __DIR__ . '/assets/tokens.css' ) );
		wp_enqueue_style( 'aladdin-contact', $base . 'contact-dock.css', array( 'aladdin-ui-tokens' ), (string) filemtime( __DIR__ . '/assets/contact-dock.css' ) );
		wp_add_inline_style( 'aladdin-contact', 'main .au-contact-dock.au-contact-inline{z-index:auto;scroll-margin-block-start:96px}@media(max-width:900px){main .au-contact-dock{z-index:auto;scroll-margin-block-start:96px}}' );
		wp_enqueue_script( 'aladdin-contact', $base . 'contact-dock.js', array(), (string) filemtime( __DIR__ . '/assets/contact-dock.js' ), true );
	}
);
/**
 * Render escaped contact markup once, including theme fallbacks.
 *
 * @return string
 */
function aladdin_site_tools_contact_markup(): string {
	static $rendered = false;
	if ( $rendered ) {
		return '';
	}
	$rendered = true;
	ob_start();
		$inline = is_page( array( 'book', 'contact' ) );
		$open   = is_page( 'contact' );
	?>
	<aside id="contact-aladdin" class="au-contact-dock <?php echo $inline ? 'au-contact-inline' : ''; ?>" aria-label="Contact the developer">
		<button class="au-contact-toggle" type="button" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>" aria-controls="aladdin-contact-panel">Contact Ahmed · More projects</button>
		<section data-clarity-mask="true" id="aladdin-contact-panel" class="au-contact-panel" aria-labelledby="aladdin-contact-title" <?php echo $open ? '' : 'hidden'; ?>>
			<button class="au-contact-close" type="button" aria-label="Close contact panel">×</button>
			<img src="<?php echo esc_url( plugin_dir_url( __FILE__ ) . 'assets/lamp-shield.svg' ); ?>" width="36" height="36" alt="Ahmed Aladdin" loading="lazy">
			<h2 id="aladdin-contact-title">Let’s build your next project</h2>
			<p>Ahmed Aladdin · WordPress &amp; full-stack developer. This booking site is one of my personal projects.</p>
			<nav class="au-contact-links" aria-label="More from Aladdin">
				<a href="https://aladdinpop.com/?utm_source=bookwell&amp;utm_medium=crosslink&amp;utm_campaign=portfolio">Portfolio</a>
				<a href="https://secure.aladdinpop.com/?utm_source=bookwell&amp;utm_medium=crosslink">WP Secure</a>
				<a href="https://bloom.aladdinpop.com/?utm_source=bookwell&amp;utm_medium=crosslink">Bloom &amp; Root</a>
				<a href="mailto:ahmed3laa3132@gmail.com?subject=Bookwell%20project%20enquiry">Email Ahmed</a>
			</nav>
			<form class="au-contact-form">
				<label for="aa-name">Name<input id="aa-name" name="name" autocomplete="name" required maxlength="100"></label>
				<label for="aa-email">Email<input id="aa-email" name="email" type="email" autocomplete="email" required maxlength="200"></label>
				<label for="aa-message">Your project or question<textarea id="aa-message" name="message" required minlength="5" maxlength="4000"></textarea></label>
				<div class="au-contact-hp" aria-hidden="true"><label for="aa-website">Website<input id="aa-website" name="website" tabindex="-1" autocomplete="off"></label></div>
				<input type="hidden" name="site" value="bookwell">
				<p class="au-contact-privacy">Your name, email and project enquiry are kept so Ahmed can reply, until you ask him to remove them. Please do not send patient or medical information.</p>
				<button class="au-contact-send" type="submit">Send to Ahmed</button>
				<p class="au-contact-status" role="status" aria-live="polite"></p>
			</form>
		</section>
	</aside>
		<?php
		return (string) ob_get_clean();
}

// Inline/mobile controls belong to the page content, before the site footer.
add_filter(
	'render_block_core/group',
	function ( $html, $block ) {
		if ( 'main' !== ( $block['attrs']['tagName'] ?? '' ) || ! preg_match( '/<\/main>\s*$/', $html ) ) {
			return $html;
		}
		return preg_replace_callback( '/<\/main>(\s*)$/', fn( $matches ) => aladdin_site_tools_contact_markup() . '</main>' . $matches[1], $html, 1 );
	},
	10,
	2
);
// Other block themes may not use a main group. Keep their contact before footer.
add_filter(
	'render_block_core/template-part',
	function ( $html, $block ) {
		return 'footer' === ( $block['attrs']['slug'] ?? '' ) ? aladdin_site_tools_contact_markup() . $html : $html;
	},
	9,
	2
);
// Classic themes retain the shared component without a duplicate on block themes.
add_action(
	'wp_footer',
	function () {
		echo aladdin_site_tools_contact_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Component escapes its dynamic values.
	}
);
