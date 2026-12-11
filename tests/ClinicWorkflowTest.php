<?php
use Bookwell\Clinic\Workflow;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../plugin/bookwell-clinic/class-workflow.php';

final class ClinicWorkflowTest extends TestCase {
	public function test_on_demand_admission_requires_dentist_and_video_mode(): void {
		self::assertTrue( Workflow::allows( 'dentist', 'requested', 'in_consultation', 'video' ) );
		self::assertFalse( Workflow::allows( 'dentist', 'requested', 'in_consultation', 'clinic' ) );
		foreach ( array( 'patient', 'receptionist' ) as $role ) {
			self::assertFalse( Workflow::allows( $role, 'requested', 'in_consultation', 'video' ) );
		}
		self::assertTrue( Workflow::allows( 'patient', 'requested', 'cancelled', 'video' ) );
		self::assertFalse( Workflow::reserves_slot( 'requested' ) );
	}

	public function test_patient_cannot_confirm_own_arrival_or_start_a_call(): void {
		self::assertTrue( Workflow::allows( 'patient', 'scheduled', 'arrival_requested', 'clinic' ) );
		self::assertFalse( Workflow::allows( 'patient', 'arrival_requested', 'checked_in', 'clinic' ) );
		self::assertFalse( Workflow::allows( 'patient', 'waiting_room', 'in_consultation', 'video' ) );
	}

	public function test_reception_confirms_arrival_but_cannot_complete_treatment(): void {
		self::assertTrue( Workflow::allows( 'receptionist', 'arrival_requested', 'checked_in', 'clinic' ) );
		self::assertFalse( Workflow::allows( 'receptionist', 'checked_in', 'in_consultation', 'clinic' ) );
		self::assertFalse( Workflow::allows( 'receptionist', 'in_consultation', 'completed', 'clinic' ) );
	}

	public function test_dentist_admits_only_the_correct_waiting_state(): void {
		self::assertTrue( Workflow::allows( 'dentist', 'waiting_room', 'in_consultation', 'video' ) );
		self::assertFalse( Workflow::allows( 'dentist', 'scheduled', 'in_consultation', 'video' ) );
		self::assertFalse( Workflow::allows( 'dentist', 'checked_in', 'in_consultation', 'video' ) );
		self::assertTrue( Workflow::allows( 'dentist', 'checked_in', 'in_consultation', 'clinic' ) );
	}

	public function test_terminal_states_cannot_be_reopened_and_unknown_roles_fail_closed(): void {
		foreach ( array( 'completed', 'cancelled' ) as $state ) {
			foreach ( array( 'patient', 'dentist', 'receptionist', 'administrator', '' ) as $role ) {
				self::assertFalse( Workflow::allows( $role, $state, 'scheduled', 'clinic' ) );
			}
		}
		self::assertFalse( Workflow::allows( 'administrator', 'scheduled', 'checked_in', 'clinic' ) );
		self::assertFalse( Workflow::allows( 'dentist', 'checked_in', 'in_consultation', 'invalid' ) );
	}

	public function test_pending_arrivals_continue_reserving_slots(): void {
		foreach ( array( 'scheduled', 'arrival_requested', 'checked_in', 'waiting_room', 'in_consultation' ) as $state ) {
			self::assertTrue( Workflow::reserves_slot( $state ) );
		}
		self::assertFalse( Workflow::reserves_slot( 'cancelled' ) );
	}
}
