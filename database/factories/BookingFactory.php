<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        // Toujours dans le futur : le service refuse les dates passées.
        $start = CarbonImmutable::today()->addDays(fake()->numberBetween(2, 120));
        $nights = fake()->numberBetween(1, 14);

        return [
            'user_id' => User::factory(),
            'property_id' => Property::factory(),
            'start_date' => $start->toDateString(),
            'end_date' => $start->addDays($nights)->toDateString(),
            'guests' => 1,
            'status' => BookingStatus::Confirmed,
            // total_price volontairement absent : le modèle le calcule.
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Pending]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => BookingStatus::Cancelled]);
    }

    public function forProperty(Property $property): static
    {
        return $this->state(fn () => ['property_id' => $property->id, 'guests' => 1]);
    }
}
