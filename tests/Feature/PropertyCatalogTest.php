<?php

namespace Tests\Feature;

use App\Livewire\PropertyCatalog;
use App\Models\Booking;
use App\Models\Property;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PropertyCatalogTest extends TestCase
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

    public function test_it_lists_properties_that_are_available(): void
    {
        Property::factory()->count(3)->create();

        Livewire::test(PropertyCatalog::class)
            ->assertViewHas('properties', fn ($properties) => $properties->total() === 3);
    }

    public function test_it_hides_a_property_booked_on_the_requested_dates(): void
    {
        $booked = Property::factory()->create(['name' => 'Bien réservé']);
        Property::factory()->create(['name' => 'Bien libre']);

        Booking::factory()->for($booked)->create([
            'start_date' => $this->day(10),
            'end_date' => $this->day(15),
        ]);

        Livewire::test(PropertyCatalog::class)
            ->set('from', $this->day(12))
            ->set('to', $this->day(14))
            ->assertDontSee('Bien réservé')
            ->assertSee('Bien libre');
    }

    public function test_it_keeps_a_property_available_for_back_to_back_dates(): void
    {
        $property = Property::factory()->create(['name' => 'Bien adjacent']);

        Booking::factory()->for($property)->create([
            'start_date' => $this->day(10),
            'end_date' => $this->day(15),
        ]);

        Livewire::test(PropertyCatalog::class)
            ->set('from', $this->day(15))
            ->set('to', $this->day(18))
            ->assertSee('Bien adjacent');
    }

    public function test_it_shows_a_property_whose_booking_was_cancelled(): void
    {
        $property = Property::factory()->create(['name' => 'Bien libéré']);

        Booking::factory()->for($property)->cancelled()->create([
            'start_date' => $this->day(10),
            'end_date' => $this->day(15),
        ]);

        Livewire::test(PropertyCatalog::class)
            ->set('from', $this->day(11))
            ->set('to', $this->day(13))
            ->assertSee('Bien libéré');
    }

    public function test_it_filters_by_search_term(): void
    {
        Property::factory()->create(['name' => 'Chalet des Alpes']);
        Property::factory()->create(['name' => 'Loft du Vieux-Port']);

        Livewire::test(PropertyCatalog::class)
            ->set('search', 'Chalet')
            ->assertSee('Chalet des Alpes')
            ->assertDontSee('Loft du Vieux-Port');
    }

    public function test_the_catalogue_link_carries_the_selected_dates(): void
    {
        $property = Property::factory()->create(['name' => 'Bien disponible']);

        $this->get(route('properties.index', [
            'from' => $this->day(10),
            'to' => $this->day(14),
        ]))
            ->assertOk()
            ->assertSee('from='.$this->day(10))
            ->assertSee('to='.$this->day(14));
    }

    public function test_it_warns_when_the_arrival_date_is_in_the_past(): void
    {
        Property::factory()->create(['name' => 'Bien visible']);

        Livewire::test(PropertyCatalog::class)
            ->set('from', $this->day(-3))
            ->set('to', $this->day(4))
            ->assertSee("La date d'arrivée ne peut pas être dans le passé.")
            ->assertSee('Bien visible');
    }

    public function test_it_warns_when_the_departure_is_before_the_arrival(): void
    {
        Livewire::test(PropertyCatalog::class)
            ->set('from', $this->day(10))
            ->set('to', $this->day(8))
            ->assertSee("La date de départ doit être postérieure à la date d'arrivée.");
    }

    public function test_an_invalid_date_filter_is_not_applied(): void
    {
        $property = Property::factory()->create(['name' => 'Bien réservé']);

        Booking::factory()->for($property)->create([
            'start_date' => $this->day(10),
            'end_date' => $this->day(15),
        ]);

        // La plage est invalide : le message s'affiche et aucune
        // propriété n'est masquée par le filtre.
        Livewire::test(PropertyCatalog::class)
            ->set('from', $this->day(-2))
            ->set('to', $this->day(20))
            ->assertSee('Bien réservé')
            ->assertSee("ne peut pas être dans le passé.");
    }

    public function test_the_booking_link_ignores_invalid_dates(): void
    {
        Property::factory()->create(['name' => 'Bien simple']);

        Livewire::test(PropertyCatalog::class)
            ->set('from', $this->day(10))
            ->set('to', $this->day(5))
            ->assertDontSee('from='.$this->day(10));
    }

    public function test_the_public_catalogue_page_renders(): void
    {
        Property::factory()->count(2)->create();

        $this->get(route('properties.index'))
            ->assertOk()
            ->assertSee('Nos biens');
    }
}
