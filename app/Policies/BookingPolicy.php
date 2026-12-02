<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    /**
     * Un administrateur peut tout faire : c'est lui qui opère le panel
     * Filament, où il doit pouvoir consulter et modifier toutes les
     * réservations, pas seulement les siennes.
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->is_admin ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Un client ne peut plus modifier une réservation annulée.
     */
    public function update(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id
            && $booking->status !== BookingStatus::Cancelled;
    }

    /**
     * Seul le propriétaire peut annuler, et seulement si le séjour n'a pas
     * commencé ni déjà été annulé.
     */
    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->canBeCancelledBy($user);
    }

    public function delete(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id
            && $booking->status === BookingStatus::Cancelled;
    }
}
