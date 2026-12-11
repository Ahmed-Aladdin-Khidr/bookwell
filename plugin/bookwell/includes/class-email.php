<?php
/**
 * HTML booking emails.
 *
 * @package Bookwell
 */

namespace Bookwell;

defined( 'ABSPATH' ) || exit;

/**
 * Simple, inline-styled HTML email that works in common mail clients.
 */
final class Email {

	/**
	 * Send an HTML email with a plain-text fallback.
	 *
	 * @param string $to      Recipient.
	 * @param string $subject Subject.
	 * @param string $heading Big heading.
	 * @param string $intro   One line under the heading.
	 * @param array  $rows    Label => value pairs.
	 * @return bool
	 */
	public static function send( string $to, string $subject, string $heading, string $intro, array $rows ): bool {
		if ( defined( 'BOOKWELL_HOSTED_DEMO' ) && BOOKWELL_HOSTED_DEMO ) {
			return true; // The fictional demo never delivers booking emails.
		}
		$html = self::html( $heading, $intro, $rows );
		$alt  = function ( $phpmailer ) use ( $heading, $intro, $rows ) {
			$text = $heading . "\n\n" . $intro . "\n\n";
			foreach ( $rows as $k => $v ) {
				$text .= $k . ': ' . $v . "\n";
			}
			$phpmailer->AltBody = $text; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer property.
		};
		add_action( 'phpmailer_init', $alt );
		$sent = wp_mail( $to, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
		remove_action( 'phpmailer_init', $alt );
		return $sent;
	}

	/**
	 * Email markup. Filter `bookwell_email_html` to replace it.
	 *
	 * @param string $heading Heading.
	 * @param string $intro   Intro line.
	 * @param array  $rows    Label => value pairs.
	 * @return string
	 */
	public static function html( string $heading, string $intro, array $rows ): string {
		$site  = get_bloginfo( 'name' );
		$color = apply_filters( 'bookwell_email_color', '#0E5E6F' );
		$table = '';
		foreach ( $rows as $label => $value ) {
			$table .= '<tr><td style="padding:10px 0;color:#6b7280;font-size:14px;width:40%;border-bottom:1px solid #eee">' . esc_html( $label ) . '</td>'
				. '<td style="padding:10px 0;color:#111827;font-size:15px;font-weight:600;border-bottom:1px solid #eee">' . esc_html( $value ) . '</td></tr>';
		}
		$html = '<!doctype html><html><body style="margin:0;background:#f4f4f5;font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f5;padding:24px 12px"><tr><td align="center">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:14px;overflow:hidden">'
			. '<tr><td style="background:' . esc_attr( $color ) . ';padding:20px 28px;color:#ffffff;font-size:18px;font-weight:700">' . esc_html( $site ) . '</td></tr>'
			. '<tr><td style="padding:28px">'
			. '<h1 style="margin:0 0 8px;font-size:24px;color:#111827">' . esc_html( $heading ) . '</h1>'
			. '<p style="margin:0 0 20px;color:#374151;font-size:15px;line-height:1.5">' . esc_html( $intro ) . '</p>'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $table . '</table>'
			. '<p style="margin:24px 0 0;color:#6b7280;font-size:13px">' . esc_html__( 'Need to change something? Just reply to this email.', 'bookwell' ) . '</p>'
			. '</td></tr></table></td></tr></table></body></html>';
		return (string) apply_filters( 'bookwell_email_html', $html, $heading, $intro, $rows );
	}
}
