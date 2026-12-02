<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_owner_can_cancel_a_future_booking(): void
    {
        $booking = Booking::factory()->create();

        $this->assertTrue($booking->user->can('cancel', $booking));
        $this->assertTrue($booking->user->can('view', $booking));
    }

    public function test_a_stranger_cannot_cancel_or_view_a_booking(): void
    {
        $booking = Booking::factory()->create();
        $intruder = User::factory()->create();

        $this->assertFalse($intruder->can('cancel', $booking));
        $this->assertFalse($intruder->can('view', $booking));
    }

    public function test_a_cancelled_booking_cannot_be_cancelled_again(): void
    {
        $booking = Booking::factory()->cancelled()->create();

        $this->assertFalse($booking->user->can('cancel', $booking));
    }

    public function test_a_started_booking_cannot_be_cancelled(): void
    {
        $booking = Booking::factory()->create([
            'start_date' => CarbonImmutable::today()->subDays(2)->toDateString(),
            'end_date' => CarbonImmutable::today()->addDays(2)->toDateString(),
        ]);

        $this->assertFalse($booking->user->can('cancel', $booking));
    }

    public function test_an_admin_can_cancel_any_booking(): void
    {
        $booking = Booking::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->assertTrue($admin->can('cancel', $booking));
        $this->assertTrue($admin->can('view', $booking));
    }
}
