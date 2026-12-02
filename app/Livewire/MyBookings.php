<?php

namespace App\Livewire;

use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class MyBookings extends Component
{
    public function cancel(int $bookingId, BookingService $service): void
    {
        // Double barrière : la requête est déjà limitée aux réservations de
        // l'utilisateur, la policy tranche ensuite sur l'action elle-même.
        $booking = Auth::user()->bookings()->findOrFail($bookingId);

        Gate::authorize('cancel', $booking);

        $service->cancel($booking);

        session()->flash('status', 'Réservation annulée.');
    }

    /**
     * @return Collection<int, Booking>
     */
    public function bookings(): Collection
    {
        return Auth::user()
            ->bookings()
            ->with('property')
            ->orderByDesc('start_date')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.my-bookings', [
            'bookings' => $this->bookings(),
        ]);
    }
}
