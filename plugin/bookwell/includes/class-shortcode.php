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
				register_block_type(
					'bookwell/service-card',
					array(
						'api_version'     => 3,
						'title'           => __( 'Bookwell service booking card', 'bookwell' ),
						'category'        => 'widgets',
						'uses_context'    => array( 'postId' ),
						'attributes'      => array(
							'bookUrl' => array(
								'type'    => 'string',
								'default' => '/book/',
							),
						),
						'render_callback' => fn( $attrs, $content, $block ) => self::render_service_card( (int) ( $block->context['postId'] ?? get_the_ID() ), $attrs['bookUrl'] ?? '/book/' ),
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
			data-max="<?php echo esc_attr( wp_date( 'Y-m-d', strtotime( '+' . (int) Plugin::settings()['days_ahead'] . ' days' ) ) ); ?>"
			data-open-days="<?php echo esc_attr( implode( ',', array_keys( Plugin::settings()['hours'] ) ) ); ?>"
			data-site="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<div class="bookwell-step">
				<h3 class="bookwell-step-title"><span>1</span> <?php esc_html_e( 'Choose a service', 'bookwell' ); ?></h3>
				<label class="screen-reader-text" for="bookwell-service"><?php esc_html_e( 'Service', 'bookwell' ); ?></label>
				<select id="bookwell-service" name="service_id" required>
					<?php foreach ( $services as $s ) : ?>
						<option value="<?php echo esc_attr( $s['id'] ); ?>" <?php selected( $preselect, $s['id'] ); ?>><?php echo esc_html( sprintf( '%s · %d min', $s['name'], $s['duration'] ) . ( $s['price'] ? ' · $' . $s['price'] : '' ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="bookwell-step">
				<h3 class="bookwell-step-title"><span>2</span> <?php esc_html_e( 'Pick a day and time', 'bookwell' ); ?></h3>
				<fieldset class="bookwell-days"><legend class="screen-reader-text"><?php esc_html_e( 'Day', 'bookwell' ); ?></legend></fieldset>
				<label class="bookwell-later"><?php esc_html_e( 'Later date', 'bookwell' ); ?> <input type="date" name="date" required></label>
				<fieldset class="bookwell-slots" aria-live="polite"><legend class="screen-reader-text"><?php esc_html_e( 'Time', 'bookwell' ); ?></legend><p><?php esc_html_e( 'Pick a day to see free times.', 'bookwell' ); ?></p></fieldset>
			</div>
			<div class="bookwell-step">
				<h3 class="bookwell-step-title"><span>3</span> <?php esc_html_e( 'Your details', 'bookwell' ); ?></h3>
				<div class="bookwell-grid">
					<label><?php esc_html_e( 'Name', 'bookwell' ); ?> <input name="name" autocomplete="name" required></label>
					<label><?php esc_html_e( 'Email', 'bookwell' ); ?> <input type="email" name="email" autocomplete="email" required></label>
					<label><?php esc_html_e( 'Phone (optional)', 'bookwell' ); ?> <input type="tel" name="phone" autocomplete="tel"></label>
				</div>
				<label><?php esc_html_e( 'Notes (optional)', 'bookwell' ); ?> <textarea name="notes" rows="3"></textarea></label>
			</div>
			<button type="submit"><?php esc_html_e( 'Confirm booking', 'bookwell' ); ?></button>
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
			$post  = get_post( $s['id'] );
			$out  .= '<li class="bookwell-service">';
			$out  .= '<h3><a href="' . esc_url( get_permalink( $s['id'] ) ) . '">' . esc_html( $s['name'] ) . '</a></h3>';
			$out  .= '<p class="bookwell-service-meta">' . esc_html( sprintf( /* translators: %d: minutes */ __( '%d min', 'bookwell' ), $s['duration'] ) ) . ' · ' . ( $s['price'] ? esc_html( '$' . $s['price'] ) : esc_html__( 'Free', 'bookwell' ) ) . '</p>';
			$intro = $post ? ( $post->post_excerpt ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( $post->post_content ), 18 ) ) : '';
			$out  .= $intro ? '<p>' . esc_html( $intro ) . '</p>' : '';
			$out  .= '<a class="bookwell-service-link" href="' . esc_url( add_query_arg( 'service', $s['id'], $atts['book_url'] ) ) . '">' . esc_html__( 'Book this', 'bookwell' ) . ' <span aria-hidden="true">→</span></a>';
			$out  .= '</li>';
		}
		return $out . '</ul>';
	}

	/**
	 * Duration, price and a Book button for one service (used on single service pages).
	 *
	 * @param int    $service_id Service post ID.
	 * @param string $book_url   Booking page URL.
	 * @return string
	 */
	public static function render_service_card( int $service_id, string $book_url ): string {
		$s = Bookings::service( $service_id );
		if ( ! $s ) {
			return '';
		}
		wp_enqueue_style( 'bookwell' );
		$price = $s['price'] ? '$' . $s['price'] : __( 'Free', 'bookwell' );
		return '<div class="bookwell-card">'
			. '<dl><div><dt>' . esc_html__( 'Duration', 'bookwell' ) . '</dt><dd>' . esc_html( sprintf( /* translators: %d: minutes */ __( '%d min', 'bookwell' ), $s['duration'] ) ) . '</dd></div>'
			. '<div><dt>' . esc_html__( 'Price', 'bookwell' ) . '</dt><dd>' . esc_html( $price ) . '</dd></div></dl>'
			. '<a class="bookwell-card-button" href="' . esc_url( add_query_arg( 'service', $s['id'], $book_url ) ) . '">' . esc_html__( 'Book this service', 'bookwell' ) . '</a>'
			. '<p class="bookwell-card-note">' . esc_html__( 'Free cancellation · Instant confirmation', 'bookwell' ) . '</p>'
			. '</div>';
	}
}
