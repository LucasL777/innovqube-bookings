<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Livewire\MyBookings;
use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MyBookingsTest extends TestCase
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

    public function test_it_only_lists_the_connected_users_bookings(): void
    {
        $me = User::factory()->create();

        $mine = Property::factory()->create(['name' => 'Mon bien']);
        $others = Property::factory()->create(['name' => 'Bien des autres']);

        Booking::factory()->for($mine)->for($me, 'user')->create();
        Booking::factory()->for($others)->create();

        Livewire::actingAs($me)
            ->test(MyBookings::class)
            ->assertSee('Mon bien')
            ->assertDontSee('Bien des autres');
    }

    public function test_a_user_can_cancel_their_own_future_booking(): void
    {
        $me = User::factory()->create();
        $booking = Booking::factory()->for($me, 'user')->create();

        Livewire::actingAs($me)
            ->test(MyBookings::class)
            ->call('cancel', $booking->id)
            ->assertHasNoErrors();

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(0, $booking->nights()->count());
    }

    public function test_a_user_cannot_cancel_a_booking_they_do_not_own(): void
    {
        $booking = Booking::factory()->create();
        $intruder = User::factory()->create();

        $this->expectException(ModelNotFoundException::class);

        Livewire::actingAs($intruder)
            ->test(MyBookings::class)
            ->call('cancel', $booking->id);
    }

    public function test_a_started_booking_cannot_be_cancelled(): void
    {
        $me = User::factory()->create();
        $booking = Booking::factory()->for($me, 'user')->create([
            'start_date' => $this->day(-2),
            'end_date' => $this->day(2),
        ]);

        try {
            Livewire::actingAs($me)
                ->test(MyBookings::class)
                ->call('cancel', $booking->id);
        } catch (AuthorizationException) {
            // Selon le contexte, Livewire propage l'exception ou la convertit
            // en réponse 403 : dans les deux cas, rien ne doit être annulé.
        }

        $this->assertNotSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }

    public function test_the_page_requires_authentication(): void
    {
        $this->get(route('bookings.index'))->assertRedirect(route('login'));
    }
}
