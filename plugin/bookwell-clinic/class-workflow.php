<?php
/**
 * Appointment transitions shared by the clinic API and its tests.
 *
 * @package BookwellClinic
 */

namespace Bookwell\Clinic;

defined( 'ABSPATH' ) || defined( 'BOOKWELL_TESTS' ) || exit;

/**
 * Pure workflow policy. Authentication, tenant and ownership checks precede this policy.
 */
final class Workflow {

	/**
	 * Check a transition against the authenticated membership role.
	 *
	 * @param string $role Membership role, never taken from a request body.
	 * @param string $from Current database state.
	 * @param string $to   Requested state.
	 * @param string $mode Appointment mode.
	 * @return bool
	 */
	public static function allows( string $role, string $from, string $to, string $mode ): bool {
		if ( ! in_array( $mode, array( 'clinic', 'video' ), true ) ) {
			return false;
		}
		$rules = array(
			'patient'      => array(
				'requested'         => array( 'cancelled' ),
				'arrival_requested' => array( 'cancelled' ),
				'waiting_room'      => array( 'cancelled' ),
				'scheduled'         => array( 'cancelled', 'clinic' === $mode ? 'arrival_requested' : 'waiting_room' ),
			),
			'receptionist' => array(
				'scheduled'         => array( 'cancelled', 'clinic' === $mode ? 'checked_in' : 'waiting_room' ),
				'arrival_requested' => 'clinic' === $mode ? array( 'checked_in', 'cancelled' ) : array(),
				'checked_in'        => array( 'cancelled' ),
				'waiting_room'      => array( 'cancelled' ),
			),
			'dentist'      => array(
				'requested'         => 'video' === $mode ? array( 'in_consultation', 'cancelled' ) : array(),
				'scheduled'         => array( 'cancelled' ),
				'arrival_requested' => array( 'cancelled' ),
				'checked_in'        => 'clinic' === $mode ? array( 'in_consultation', 'cancelled' ) : array(),
				'waiting_room'      => 'video' === $mode ? array( 'in_consultation', 'cancelled' ) : array(),
				'in_consultation'   => array( 'completed' ),
			),
		);
		return in_array( $to, $rules[ $role ][ $from ] ?? array(), true );
	}

	/**
	 * States that continue reserving a dentist's time.
	 *
	 * @param string $state Appointment state.
	 * @return bool
	 */
	public static function reserves_slot( string $state ): bool {
		return in_array( $state, array( 'scheduled', 'arrival_requested', 'checked_in', 'waiting_room', 'in_consultation' ), true );
	}
}
