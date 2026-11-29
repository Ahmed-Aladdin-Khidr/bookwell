<?php
/**
 * [bookwell] booking form.
 *
 * @package Bookwell
 */

namespace Bookwell;

defined( 'ABSPATH' ) || exit;

/**
 * Front-end form.
 */
final class Shortcode {

	/**
	 * Register shortcode and assets.
	 */
	public static function boot(): void {
		add_shortcode( 'bookwell', array( __CLASS__, 'render' ) );
		// Register on init: block themes render content (and this shortcode) before wp_enqueue_scripts.
		add_action(
			'init',
			function () {
				wp_register_style( 'bookwell', plugins_url( 'assets/bookwell.css', BOOKWELL_FILE ), array(), BOOKWELL_VERSION );
				wp_register_script( 'bookwell', plugins_url( 'assets/bookwell.js', BOOKWELL_FILE ), array(), BOOKWELL_VERSION, true );
			}
		);
	}

	/**
	 * Form markup; bookwell.js fills slots and submits via REST.
	 *
	 * @return string
	 */
	public static function render(): string {
		wp_enqueue_style( 'bookwell' );
		wp_enqueue_script( 'bookwell' );
		$services = Plugin::services();
		if ( ! $services ) {
			return '<p>' . esc_html__( 'No services yet.', 'bookwell' ) . '</p>';
		}
		ob_start();
		?>
		<form class="bookwell" novalidate
			data-api="<?php echo esc_url( rest_url( Rest::NS ) ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>"
			data-today="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"
			data-max="<?php echo esc_attr( wp_date( 'Y-m-d', strtotime( '+' . (int) Plugin::settings()['days_ahead'] . ' days' ) ) ); ?>">
			<label><?php esc_html_e( 'Service', 'bookwell' ); ?>
				<select name="service_id" required>
					<?php foreach ( $services as $s ) : ?>
						<option value="<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( sprintf( '%s · %d min', $s['name'], $s['duration'] ) . ( $s['price'] ? ' · $' . $s['price'] : '' ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Date', 'bookwell' ); ?>
				<input type="date" name="date" required>
			</label>
			<fieldset class="bookwell-slots" aria-live="polite"><legend><?php esc_html_e( 'Time', 'bookwell' ); ?></legend><p><?php esc_html_e( 'Pick a date to see free times.', 'bookwell' ); ?></p></fieldset>
			<label><?php esc_html_e( 'Name', 'bookwell' ); ?> <input name="name" autocomplete="name" required></label>
			<label><?php esc_html_e( 'Email', 'bookwell' ); ?> <input type="email" name="email" autocomplete="email" required></label>
			<label><?php esc_html_e( 'Phone (optional)', 'bookwell' ); ?> <input type="tel" name="phone" autocomplete="tel"></label>
			<label><?php esc_html_e( 'Notes (optional)', 'bookwell' ); ?> <textarea name="notes" rows="3"></textarea></label>
			<button type="submit"><?php esc_html_e( 'Book appointment', 'bookwell' ); ?></button>
			<p class="bookwell-msg" role="status"></p>
		</form>
		<?php
		return (string) ob_get_clean();
	}
}
