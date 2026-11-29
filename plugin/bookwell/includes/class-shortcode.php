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
		add_shortcode( 'bookwell_services', array( __CLASS__, 'render_services' ) );
		// Same grid as a dynamic block: shortcodes do not run inside block templates.
		add_action(
			'init',
			function () {
				register_block_type(
					'bookwell/services',
					array(
						'api_version'     => 3,
						'title'           => __( 'Bookwell services', 'bookwell' ),
						'category'        => 'widgets',
						'attributes'      => array(
							'bookUrl' => array(
								'type'    => 'string',
								'default' => '/book/',
							),
						),
						'render_callback' => fn( $attrs ) => self::render_services( array( 'book_url' => $attrs['bookUrl'] ?? '/book/' ) ),
					)
				);
			}
		);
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
		// "Book" links from the services grid pass ?service=<id>.
		$preselect = isset( $_GET['service'] ) ? absint( $_GET['service'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preselect.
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
						<option value="<?php echo esc_attr( $s['id'] ); ?>" <?php selected( $preselect, $s['id'] ); ?>><?php echo esc_html( sprintf( '%s · %d min', $s['name'], $s['duration'] ) . ( $s['price'] ? ' · $' . $s['price'] : '' ) ); ?></option>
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

	/**
	 * [bookwell_services book_url="/book/"]: cards with duration, price and a Book link.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_services( $atts ): string {
		$atts     = shortcode_atts( array( 'book_url' => '/book/' ), $atts, 'bookwell_services' );
		$services = Plugin::services();
		if ( ! $services ) {
			return '';
		}
		wp_enqueue_style( 'bookwell' );
		$out = '<ul class="bookwell-services">';
		foreach ( $services as $s ) {
			$post = get_post( $s['id'] );
			$out .= '<li class="bookwell-service">';
			$out .= '<h3>' . esc_html( $s['name'] ) . '</h3>';
			$out .= '<p class="bookwell-service-meta">' . esc_html( sprintf( /* translators: %d: minutes */ __( '%d min', 'bookwell' ), $s['duration'] ) ) . ' · ' . ( $s['price'] ? esc_html( '$' . $s['price'] ) : esc_html__( 'Free', 'bookwell' ) ) . '</p>';
			$out .= $post && $post->post_content ? '<p>' . esc_html( wp_strip_all_tags( $post->post_content ) ) . '</p>' : '';
			$out .= '<a class="bookwell-service-link" href="' . esc_url( add_query_arg( 'service', $s['id'], $atts['book_url'] ) ) . '">' . esc_html__( 'Book this', 'bookwell' ) . ' <span aria-hidden="true">→</span></a>';
			$out .= '</li>';
		}
		return $out . '</ul>';
	}
}
