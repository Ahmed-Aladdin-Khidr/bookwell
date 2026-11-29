<?php
/**
 * Pure slot maths: no WordPress calls, so it is unit-tested on its own.
 *
 * @package Bookwell
 */

namespace Bookwell;

defined( 'ABSPATH' ) || defined( 'BOOKWELL_TESTS' ) || exit;

/**
 * Builds free time slots for one day.
 */
final class Slot_Calculator {

	/**
	 * Free slots for a day.
	 *
	 * @param string $date      Day as Y-m-d.
	 * @param array  $hours     Weekly hours: [ 1 => ['09:00','17:00'], ... ] keyed by ISO weekday (1 = Monday). Missing day = closed.
	 * @param int    $duration  Service length in minutes.
	 * @param int    $step      Minutes between slot starts.
	 * @param array  $busy      Taken ranges as [ ['start' => 'Y-m-d H:i', 'end' => 'Y-m-d H:i'], ... ].
	 * @param string $now       Current local time 'Y-m-d H:i'; slots that start before it are dropped.
	 * @return string[]         Slot start times as 'H:i'.
	 */
	public static function free_slots( string $date, array $hours, int $duration, int $step, array $busy, string $now ): array {
		if ( $duration <= 0 || $step <= 0 ) {
			return array();
		}
		$day = \DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
		if ( ! $day || $day->format( 'Y-m-d' ) !== $date ) {
			return array();
		}
		$weekday = (int) $day->format( 'N' );
		if ( empty( $hours[ $weekday ] ) || count( $hours[ $weekday ] ) !== 2 ) {
			return array();
		}

		$open  = self::minutes( $hours[ $weekday ][0] );
		$close = self::minutes( $hours[ $weekday ][1] );
		if ( null === $open || null === $close || $close <= $open ) {
			return array();
		}

		$taken = array();
		foreach ( $busy as $range ) {
			if ( substr( $range['start'], 0, 10 ) !== $date ) {
				continue;
			}
			$taken[] = array( self::minutes( substr( $range['start'], 11, 5 ) ), self::minutes( substr( $range['end'], 11, 5 ) ) );
		}

		$now_min = null;
		if ( substr( $now, 0, 10 ) === $date ) {
			$now_min = self::minutes( substr( $now, 11, 5 ) );
		} elseif ( $now > $date ) {
			return array(); // Past day.
		}

		$slots = array();
		for ( $start = $open; $start + $duration <= $close; $start += $step ) {
			$end = $start + $duration;
			if ( null !== $now_min && $start <= $now_min ) {
				continue;
			}
			foreach ( $taken as $t ) {
				if ( $start < $t[1] && $end > $t[0] ) {
					continue 2;
				}
			}
			$slots[] = sprintf( '%02d:%02d', intdiv( $start, 60 ), $start % 60 );
		}
		return $slots;
	}

	/**
	 * 'H:i' to minutes after midnight.
	 *
	 * @param string $time Time string.
	 * @return int|null
	 */
	public static function minutes( string $time ): ?int {
		if ( ! preg_match( '/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $m ) ) {
			return null;
		}
		return (int) $m[1] * 60 + (int) $m[2];
	}
}
