<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Filament\Resources\BookingResource\Pages\ListBookings;
use App\Filament\Widgets\PendingBookings;
use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminBookingActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->admin()->create());
    }

    private function day(int $offset): string
    {
        return CarbonImmutable::today()->addDays($offset)->toDateString();
    }

    public function test_an_admin_can_validate_a_pending_booking(): void
    {
        $booking = Booking::factory()->pending()->create();

        Livewire::test(ListBookings::class)
            ->callTableAction('confirm', $booking)
            ->assertHasNoTableActionErrors();

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_an_admin_can_refuse_a_booking_and_free_the_period(): void
    {
        $property = Property::factory()->create();

        $booking = app(BookingService::class)->create(
            User::factory()->create(),
            $property,
            ['start_date' => $this->day(10), 'end_date' => $this->day(13)],
        );

        $this->assertSame(3, $booking->nights()->count());

        Livewire::test(ListBookings::class)
            ->callTableAction('refuse', $booking)
            ->assertHasNoTableActionErrors();

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(0, $booking->nights()->count());
    }

    public function test_a_cancelled_booking_offers_no_moderation_action(): void
    {
        $booking = Booking::factory()->cancelled()->create();

        Livewire::test(ListBookings::class)
            ->assertTableActionHidden('confirm', $booking)
            ->assertTableActionHidden('refuse', $booking);
    }

    public function test_the_dashboard_lists_only_pending_bookings(): void
    {
        $pending = Booking::factory()->pending()->count(2)->create();
        Booking::factory()->count(3)->create();

        Livewire::test(PendingBookings::class)
            ->assertCanSeeTableRecords($pending)
            ->assertCountTableRecords(2);
    }
}
