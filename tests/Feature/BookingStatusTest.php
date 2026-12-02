<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingStatusTest extends TestCase
{
    use RefreshDatabase;

    private function day(int $offset): string
    {
        return CarbonImmutable::today()->addDays($offset)->toDateString();
    }

    public function test_a_pending_booking_can_be_confirmed(): void
    {
        $booking = Booking::factory()->pending()->create();

        app(BookingService::class)->confirm($booking);

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_a_cancelled_booking_cannot_be_confirmed(): void
    {
        $booking = Booking::factory()->cancelled()->create();

        $this->expectException(ValidationException::class);

        app(BookingService::class)->confirm($booking);
    }

    public function test_a_confirmed_booking_cannot_go_back_to_pending(): void
    {
        $booking = Booking::factory()->create(); // confirmed

        $this->expectException(ValidationException::class);

        app(BookingService::class)->transitionTo($booking, BookingStatus::Pending);
    }

    public function test_a_cancelled_booking_cannot_be_reactivated(): void
    {
        $booking = Booking::factory()->cancelled()->create();

        $this->expectException(ValidationException::class);

        app(BookingService::class)->transitionTo($booking, BookingStatus::Confirmed);
    }

    public function test_a_confirmed_booking_can_be_refused_and_frees_its_nights(): void
    {
        $property = \App\Models\Property::factory()->create();

        $booking = app(BookingService::class)->create(
            User::factory()->create(),
            $property,
            ['start_date' => $this->day(10), 'end_date' => $this->day(13)],
        );

        app(BookingService::class)->confirm($booking);

        $this->assertSame(3, $booking->nights()->count());

        app(BookingService::class)->transitionTo($booking, BookingStatus::Cancelled);

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(0, $booking->nights()->count());
    }

    public function test_cancelling_releases_the_nights_of_the_period(): void
    {
        $property = \App\Models\Property::factory()->create();
        $booking = app(BookingService::class)->create(
            User::factory()->create(),
            $property,
            ['start_date' => $this->day(10), 'end_date' => $this->day(13)],
        );

        $this->assertSame(3, $booking->nights()->count());

        app(BookingService::class)->cancel($booking);

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(0, $booking->nights()->count());
    }

    public function test_the_same_period_can_be_booked_again_after_a_cancellation(): void
    {
        $property = \App\Models\Property::factory()->create();
        $user = User::factory()->create();

        $first = app(BookingService::class)->create($user, $property, [
            'start_date' => $this->day(10),
            'end_date' => $this->day(13),
        ]);

        app(BookingService::class)->cancel($first);

        $second = app(BookingService::class)->create($user, $property, [
            'start_date' => $this->day(10),
            'end_date' => $this->day(13),
        ]);

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(3, $second->nights()->count());
    }
}
