<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingRescheduleTest extends TestCase
{
    use RefreshDatabase;

    private function day(int $offset): string
    {
        return CarbonImmutable::today()->addDays($offset)->toDateString();
    }

    public function test_rescheduling_rejects_an_overlapping_period(): void
    {
        $property = Property::factory()->create();

        $booking = Booking::factory()->for($property)->create([
            'start_date' => $this->day(10),
            'end_date' => $this->day(13),
        ]);

        Booking::factory()->for($property)->create([
            'start_date' => $this->day(20),
            'end_date' => $this->day(25),
        ]);

        $this->expectException(ValidationException::class);

        app(BookingService::class)->reschedule(
            $booking,
            $property,
            CarbonImmutable::parse($this->day(21)),
            CarbonImmutable::parse($this->day(23)),
        );
    }

    public function test_rescheduling_rewrites_the_nights_and_the_price(): void
    {
        $property = Property::factory()->create(['price_per_night' => 100]);
        $booking = app(BookingService::class)->create(
            User::factory()->create(),
            $property,
            ['start_date' => $this->day(10), 'end_date' => $this->day(13)],
        );

        $this->assertSame(3, $booking->nights()->count());
        $this->assertEqualsWithDelta(300.0, (float) $booking->total_price, 0.001);

        app(BookingService::class)->reschedule(
            $booking,
            $property,
            CarbonImmutable::parse($this->day(20)),
            CarbonImmutable::parse($this->day(24)),
        );

        $booking->refresh();

        $this->assertSame(4, $booking->nights()->count());
        $this->assertSame($this->day(20), $booking->start_date->toDateString());
        $this->assertEqualsWithDelta(400.0, (float) $booking->total_price, 0.001);
    }

    public function test_rescheduling_to_a_free_period_keeps_the_old_nights_available(): void
    {
        $property = Property::factory()->create();
        $booking = app(BookingService::class)->create(
            User::factory()->create(),
            $property,
            ['start_date' => $this->day(10), 'end_date' => $this->day(13)],
        );

        app(BookingService::class)->reschedule(
            $booking,
            $property,
            CarbonImmutable::parse($this->day(20)),
            CarbonImmutable::parse($this->day(22)),
        );

        // La période libérée est de nouveau réservable.
        $new = app(BookingService::class)->create(
            User::factory()->create(),
            $property,
            ['start_date' => $this->day(10), 'end_date' => $this->day(13)],
        );

        $this->assertNotNull($new->id);
    }
}
