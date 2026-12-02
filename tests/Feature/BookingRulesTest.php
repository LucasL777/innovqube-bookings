<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingNight;
use App\Models\Property;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingRulesTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(BookingService::class);
    }

    private function day(int $offset): string
    {
        return CarbonImmutable::today()->addDays($offset)->toDateString();
    }

    private function existingBooking(
        Property $property,
        string $start,
        string $end,
        BookingStatus $status = BookingStatus::Confirmed,
    ): Booking {
        return Booking::factory()->for($property)->create([
            'start_date' => $start,
            'end_date' => $end,
            'status' => $status,
        ]);
    }

    public function test_it_rejects_a_booking_that_overlaps_an_existing_one(): void
    {
        $property = Property::factory()->create();
        $this->existingBooking($property, $this->day(10), $this->day(15));

        $this->expectException(ValidationException::class);

        $this->service->create(User::factory()->create(), $property, [
            'start_date' => $this->day(12),
            'end_date' => $this->day(14),
        ]);
    }

    public function test_it_allows_back_to_back_bookings(): void
    {
        $property = Property::factory()->create();
        $this->existingBooking($property, $this->day(10), $this->day(15));

        $booking = $this->service->create(User::factory()->create(), $property, [
            'start_date' => $this->day(15),
            'end_date' => $this->day(18),
        ]);

        $this->assertSame(2, $property->bookings()->count());
        $this->assertSame(3, $booking->nightsCount());
    }

    public function test_it_ignores_cancelled_bookings_when_checking_availability(): void
    {
        $property = Property::factory()->create();
        $this->existingBooking($property, $this->day(10), $this->day(15), BookingStatus::Cancelled);

        $this->service->create(User::factory()->create(), $property, [
            'start_date' => $this->day(11),
            'end_date' => $this->day(13),
        ]);

        $this->assertSame(2, $property->bookings()->count());
    }

    public function test_it_computes_the_total_price_from_the_number_of_nights(): void
    {
        $property = Property::factory()->create(['price_per_night' => 120]);

        $booking = $this->service->create(User::factory()->create(), $property, [
            'start_date' => $this->day(1),
            'end_date' => $this->day(4),
        ]);

        $this->assertSame(3, $booking->nightsCount());
        $this->assertEqualsWithDelta(360.0, (float) $booking->total_price, 0.001);
        $this->assertSame(3, $booking->nights()->count());
    }

    public function test_it_rejects_a_start_date_in_the_past(): void
    {
        $property = Property::factory()->create();

        $this->expectException(ValidationException::class);

        $this->service->create(User::factory()->create(), $property, [
            'start_date' => $this->day(-1),
            'end_date' => $this->day(1),
        ]);
    }

    public function test_the_database_rejects_two_bookings_on_the_same_night(): void
    {
        $property = Property::factory()->create();
        $first = $this->existingBooking($property, $this->day(20), $this->day(22));
        $second = $this->existingBooking($property, $this->day(25), $this->day(27));

        BookingNight::create([
            'booking_id' => $first->id,
            'property_id' => $property->id,
            'date' => $this->day(21),
        ]);

        $this->expectException(QueryException::class);

        BookingNight::create([
            'booking_id' => $second->id,
            'property_id' => $property->id,
            'date' => $this->day(21),
        ]);
    }
}
