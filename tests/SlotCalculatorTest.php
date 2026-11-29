<?php
use Bookwell\Slot_Calculator as S;
use PHPUnit\Framework\TestCase;

final class SlotCalculatorTest extends TestCase {
	private array $hours = [ 1 => [ '09:00', '12:00' ], 6 => [ '10:00', '11:00' ] ];

	public function test_open_day_slots_every_step(): void {
		// 2027-01-04 is a Monday.
		$this->assertSame( [ '09:00', '09:30', '10:00', '10:30', '11:00', '11:30' ], S::free_slots( '2027-01-04', $this->hours, 30, 30, [], '2027-01-01 08:00' ) );
	}

	public function test_long_service_must_fit_before_close(): void {
		$this->assertSame( [ '09:00', '10:00' ], S::free_slots( '2027-01-04', $this->hours, 120, 60, [], '2027-01-01 08:00' ) );
	}

	public function test_closed_day_has_no_slots(): void {
		$this->assertSame( [], S::free_slots( '2027-01-05', $this->hours, 30, 30, [], '2027-01-01 08:00' ) );
	}

	public function test_overlapping_bookings_are_removed(): void {
		$busy = [ [ 'start' => '2027-01-04 10:00', 'end' => '2027-01-04 10:45' ] ];
		$this->assertSame( [ '09:00', '09:30', '11:00', '11:30' ], S::free_slots( '2027-01-04', $this->hours, 30, 30, $busy, '2027-01-01 08:00' ) );
	}

	public function test_slot_ending_exactly_at_booking_start_is_free(): void {
		$busy = [ [ 'start' => '2027-01-04 09:30', 'end' => '2027-01-04 10:00' ] ];
		$this->assertContains( '09:00', S::free_slots( '2027-01-04', $this->hours, 30, 30, $busy, '2027-01-01 08:00' ) );
	}

	public function test_bookings_on_other_days_are_ignored(): void {
		$busy = [ [ 'start' => '2027-01-11 09:00', 'end' => '2027-01-11 12:00' ] ];
		$this->assertCount( 6, S::free_slots( '2027-01-04', $this->hours, 30, 30, $busy, '2027-01-01 08:00' ) );
	}

	public function test_today_drops_past_and_current_times(): void {
		$this->assertSame( [ '10:30', '11:00', '11:30' ], S::free_slots( '2027-01-04', $this->hours, 30, 30, [], '2027-01-04 10:00' ) );
	}

	public function test_past_day_has_no_slots(): void {
		$this->assertSame( [], S::free_slots( '2027-01-04', $this->hours, 30, 30, [], '2027-01-05 08:00' ) );
	}

	public function test_bad_input_returns_empty(): void {
		$this->assertSame( [], S::free_slots( '2027-02-30', $this->hours, 30, 30, [], '2027-01-01 08:00' ) );
		$this->assertSame( [], S::free_slots( '2027-01-04', $this->hours, 0, 30, [], '2027-01-01 08:00' ) );
		$this->assertSame( [], S::free_slots( '2027-01-04', [ 1 => [ '12:00', '09:00' ] ], 30, 30, [], '2027-01-01 08:00' ) );
	}

	public function test_minutes_parser(): void {
		$this->assertSame( 570, S::minutes( '09:30' ) );
		$this->assertNull( S::minutes( '24:00' ) );
		$this->assertNull( S::minutes( '9:30' ) );
	}
}
