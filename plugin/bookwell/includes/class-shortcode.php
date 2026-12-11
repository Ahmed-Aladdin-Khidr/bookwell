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
							'bookUrl'      => array(
								'type'    => 'string',
								'default' => '/book/',
							),
							'headingLevel' => array(
								'type'    => 'integer',
								'default' => 3,
							),
						),
						'render_callback' => fn( $attrs ) => self::render_services(
							array(
								'book_url'      => $attrs['bookUrl'] ?? '/book/',
								'heading_level' => $attrs['headingLevel'] ?? 3,
							)
						),
					)
				);
				register_block_type(
					'bookwell/hours',
					array(
						'api_version'     => 3,
						'title'           => __( 'Bookwell opening hours', 'bookwell' ),
						'category'        => 'widgets',
						'attributes'      => array(
							'compact' => array(
								'type'    => 'boolean',
								'default' => false,
							),
						),
						'render_callback' => fn( $attrs ) => self::render_hours( ! empty( $attrs['compact'] ) ),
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
			data-demo="<?php echo defined( 'BOOKWELL_HOSTED_DEMO' ) && BOOKWELL_HOSTED_DEMO ? '1' : '0'; ?>"
			data-api="<?php echo esc_url( rest_url( Rest::NS ) ); ?>"
			data-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>"
			data-today="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"
			data-max="<?php echo esc_attr( wp_date( 'Y-m-d', strtotime( '+' . (int) Plugin::settings()['days_ahead'] . ' days' ) ) ); ?>"
			data-open-days="<?php echo esc_attr( implode( ',', array_keys( Plugin::settings()['hours'] ) ) ); ?>"
			data-site="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<div class="bookwell-step">
				<h2 class="bookwell-step-title"><span>1</span> <?php esc_html_e( 'Choose a service', 'bookwell' ); ?></h2>
				<label class="screen-reader-text" for="bookwell-service"><?php esc_html_e( 'Service', 'bookwell' ); ?></label>
				<select id="bookwell-service" name="service_id" required>
					<?php foreach ( $services as $s ) : ?>
						<option value="<?php echo esc_attr( $s['id'] ); ?>" <?php selected( $preselect, $s['id'] ); ?>><?php echo esc_html( sprintf( '%s · %d min', $s['name'], $s['duration'] ) . ( $s['price'] ? ' · $' . $s['price'] : '' ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="bookwell-step">
				<h2 class="bookwell-step-title"><span>2</span> <?php esc_html_e( 'Pick a day and time', 'bookwell' ); ?></h2>
				<fieldset class="bookwell-days"><legend class="screen-reader-text"><?php esc_html_e( 'Day', 'bookwell' ); ?></legend></fieldset>
				<label class="bookwell-later"><?php esc_html_e( 'Later date', 'bookwell' ); ?> <input type="date" name="date" required></label>
				<fieldset class="bookwell-slots" aria-live="polite"><legend class="screen-reader-text"><?php esc_html_e( 'Time', 'bookwell' ); ?></legend><p><?php esc_html_e( 'Pick a day to see free times.', 'bookwell' ); ?></p></fieldset>
			</div>
			<div class="bookwell-step">
				<h2 class="bookwell-step-title"><span>3</span> <?php esc_html_e( 'Your details', 'bookwell' ); ?></h2>
				<div class="bookwell-grid">
					<label><?php esc_html_e( 'Name', 'bookwell' ); ?> <input name="name" autocomplete="name" required></label>
					<label><?php esc_html_e( 'Email', 'bookwell' ); ?> <input type="email" name="email" autocomplete="email" required></label>
					<label><?php esc_html_e( 'Phone (optional)', 'bookwell' ); ?> <input type="tel" name="phone" autocomplete="tel"></label>
				</div>
				<label><?php esc_html_e( 'Notes (optional)', 'bookwell' ); ?> <textarea name="notes" rows="3"></textarea></label>
				<?php if ( defined( 'BOOKWELL_HOSTED_DEMO' ) && BOOKWELL_HOSTED_DEMO ) : ?>
				<label class="bookwell-project-optin"><input type="checkbox" name="contact_ahmed" value="1"> I’d like Ahmed to contact me about a project. Keep my name and email as a real enquiry, separate from this fictional booking.</label>
				<?php endif; ?>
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
		$atts     = shortcode_atts(
			array(
				'book_url'      => '/book/',
				'heading_level' => 3,
			),
			$atts,
			'bookwell_services'
		);
		$h        = 'h' . min( 6, max( 2, (int) $atts['heading_level'] ) );
		$services = Plugin::services();
		if ( ! $services ) {
			return '';
		}
		wp_enqueue_style( 'bookwell' );
		$out = '<ul class="bookwell-services">';
		foreach ( $services as $s ) {
			$post  = get_post( $s['id'] );
			$out  .= '<li class="bookwell-service">';
			$out  .= '<' . $h . ' class="bookwell-service-title"><a href="' . esc_url( get_permalink( $s['id'] ) ) . '">' . esc_html( $s['name'] ) . '</a></' . $h . '>';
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

	/**
	 * Opening hours from Bookwell settings, so the site always matches what can be booked.
	 *
	 * @param bool $compact Group equal neighbouring days (Mon–Fri) for footers.
	 * @return string
	 */
	public static function render_hours( bool $compact = false ): string {
		wp_enqueue_style( 'bookwell' );
		$hours = Plugin::settings()['hours'];
		$today = (int) wp_date( 'N' );
		$now   = (int) wp_date( 'G' ) * 60 + (int) wp_date( 'i' );
		$names = array();
		foreach ( range( 1, 7 ) as $n ) {
			// 2024-01-01 was a Monday.
			$names[ $n ] = wp_date( $compact ? 'D' : 'l', strtotime( '2024-01-0' . $n . ' 12:00' ), new \DateTimeZone( 'UTC' ) );
		}
		$label = fn( $n ) => isset( $hours[ $n ] ) ? $hours[ $n ][0] . '–' . $hours[ $n ][1] : __( 'Closed', 'bookwell' );

		$rows = array();
		if ( $compact ) {
			$start = 1;
			for ( $n = 2; $n <= 8; $n++ ) {
				if ( $n <= 7 && $label( $n ) === $label( $start ) ) {
					continue;
				}
				$rows[] = array( $start === $n - 1 ? $names[ $start ] : $names[ $start ] . '–' . $names[ $n - 1 ], $label( $start ), $today >= $start && $today <= $n - 1 );
				$start  = $n;
			}
		} else {
			foreach ( range( 1, 7 ) as $n ) {
				$rows[] = array( $names[ $n ], $label( $n ), $n === $today );
			}
		}

		$open = isset( $hours[ $today ] )
			&& $now >= Slot_Calculator::minutes( $hours[ $today ][0] )
			&& $now < Slot_Calculator::minutes( $hours[ $today ][1] );
		$out  = '<div class="bookwell-hours' . ( $compact ? ' is-compact' : '' ) . '">';
		$out .= '<p class="bookwell-hours-status ' . ( $open ? 'is-open' : 'is-closed' ) . '">' . ( $open ? esc_html__( 'Open now', 'bookwell' ) : esc_html__( 'Closed now', 'bookwell' ) ) . '</p><dl>';
		foreach ( $rows as $r ) {
			$out .= '<div' . ( $r[2] ? ' class="is-today"' : '' ) . '><dt>' . esc_html( $r[0] ) . '</dt><dd>' . esc_html( $r[1] ) . '</dd></div>';
		}
		return $out . '</dl></div>';
	}
}
