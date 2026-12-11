<?php
/**
 * Plugin Name: Aladdin Site Tools
 * Description: Shared, nonblocking developer contact and project discovery for personal WordPress projects.
 * Version: 1.0.0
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
		wp_enqueue_script( 'aladdin-contact', $base . 'contact-dock.js', array(), (string) filemtime( __DIR__ . '/assets/contact-dock.js' ), true );
	}
);
add_action(
	'wp_footer',
	function () {
		$inline = is_page( array( 'book', 'contact' ) );
		$open   = is_page( 'contact' );
		?>
	<aside id="contact-aladdin" class="au-contact-dock <?php echo $inline ? 'au-contact-inline' : ''; ?>" aria-label="Contact the developer">
		<button class="au-contact-toggle" type="button" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>" aria-controls="aladdin-contact-panel">Contact Ahmed · More projects</button>
		<section id="aladdin-contact-panel" class="au-contact-panel" aria-labelledby="aladdin-contact-title" <?php echo $open ? '' : 'hidden'; ?>>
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
				<p class="au-contact-privacy">This is a real enquiry to Ahmed, separate from the fictional booking demo. Your name, email and message are kept so I can reply, until you ask me to remove them.</p>
				<button class="au-contact-send" type="submit">Send to Ahmed</button>
				<p class="au-contact-status" role="status" aria-live="polite"></p>
			</form>
		</section>
	</aside>
		<?php
	}
);
