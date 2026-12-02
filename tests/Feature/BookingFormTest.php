<?php

namespace Tests\Feature;

use App\Livewire\BookingForm;
use App\Models\Booking;
use App\Models\BookingNight;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BookingFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function day(int $offset): string
    {
        return CarbonImmutable::today()->addDays($offset)->toDateString();
    }

    public function test_it_computes_the_total_price_live(): void
    {
        $property = Property::factory()->create(['price_per_night' => 120]);

        Livewire::actingAs(User::factory()->create())
            ->test(BookingForm::class, ['property' => $property])
            ->set('start_date', $this->day(10))
            ->set('end_date', $this->day(13))
            ->assertSee('3 nuit(s)')
            ->assertSee('360,00');
    }

    public function test_it_creates_the_booking_with_its_nights_and_redirects(): void
    {
        $property = Property::factory()->create(['price_per_night' => 120]);
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(BookingForm::class, ['property' => $property])
            ->set('start_date', $this->day(10))
            ->set('end_date', $this->day(13))
            ->set('guests', 1)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'property_id' => $property->id,
            'user_id' => $user->id,
            'start_date' => $this->day(10),
            'end_date' => $this->day(13),
            'total_price' => 360.00,
        ]);

        $this->assertSame(3, BookingNight::where('property_id', $property->id)->count());
    }

    public function test_it_shows_a_field_error_when_the_period_overlaps(): void
    {
        $property = Property::factory()->create();

        Booking::factory()->for($property)->create([
            'start_date' => $this->day(10),
            'end_date' => $this->day(15),
        ]);

        Livewire::actingAs(User::factory()->create())
            ->test(BookingForm::class, ['property' => $property])
            ->set('start_date', $this->day(12))
            ->set('end_date', $this->day(14))
            ->call('save')
            ->assertHasErrors('start_date')
            ->assertNoRedirect();

        $this->assertSame(1, Booking::where('property_id', $property->id)->count());
    }

    public function test_it_rejects_a_past_arrival_date(): void
    {
        $property = Property::factory()->create();

        Livewire::actingAs(User::factory()->create())
            ->test(BookingForm::class, ['property' => $property])
            ->set('start_date', $this->day(-2))
            ->set('end_date', $this->day(2))
            ->call('save')
            ->assertHasErrors('start_date');
    }

    public function test_it_rejects_a_departure_before_the_arrival(): void
    {
        $property = Property::factory()->create();

        Livewire::actingAs(User::factory()->create())
            ->test(BookingForm::class, ['property' => $property])
            ->set('start_date', $this->day(10))
            ->set('end_date', $this->day(8))
            ->call('save')
            ->assertHasErrors('end_date');
    }

    public function test_it_prefills_the_dates_chosen_in_the_catalogue(): void
    {
        $property = Property::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('properties.book', [
                'property' => $property,
                'from' => $this->day(10),
                'to' => $this->day(14),
            ]))
            ->assertOk()
            ->assertSee(\Carbon\CarbonImmutable::parse($this->day(10))->format('d/m/Y'))
            ->assertSee(\Carbon\CarbonImmutable::parse($this->day(14))->format('d/m/Y'));
    }

    public function test_it_falls_back_on_default_dates_when_the_query_string_is_invalid(): void
    {
        $property = Property::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('properties.book', [
                'property' => $property,
                'from' => 'pas-une-date',
                'to' => '2026-12-40',
            ]))
            ->assertOk();
    }

    public function test_the_back_link_keeps_the_catalogue_filters(): void
    {
        $property = Property::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('properties.book', [
                'property' => $property,
                'from' => $this->day(10),
                'to' => $this->day(14),
            ]))
            ->assertOk()
            ->assertSee('from='.$this->day(10));
    }

    public function test_the_form_requires_authentication(): void
    {
        $property = Property::factory()->create();

        $this->get(route('properties.book', $property))
            ->assertRedirect(route('login'));
    }
}
