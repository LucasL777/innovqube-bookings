<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private BookingAvailability $availability) {}

    /**
     * Point d'entrée unique de la création d'une réservation, utilisé par
     * Livewire comme par Filament : impossible de contourner la règle.
     */
    public function create(User $user, Property $property, array $data): Booking
    {
        $start = CarbonImmutable::parse($data['start_date'])->startOfDay();
        $end = CarbonImmutable::parse($data['end_date'])->startOfDay();

        if ($end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages([
                'end_date' => 'La date de fin doit être postérieure à la date de début.',
            ]);
        }

        if ($start->lessThan(CarbonImmutable::today())) {
            throw ValidationException::withMessages([
                'start_date' => 'La date de début ne peut pas être dans le passé.',
            ]);
        }

        $guests = (int) ($data['guests'] ?? 1);

        if ($guests > $property->capacity) {
            throw ValidationException::withMessages([
                'guests' => "Ce bien accueille au maximum {$property->capacity} personne(s).",
            ]);
        }

        $status = $data['status'] ?? BookingStatus::Pending;

        if (! $status instanceof BookingStatus) {
            $status = BookingStatus::from($status);
        }

        if ($status === BookingStatus::Cancelled) {
            throw ValidationException::withMessages([
                'status' => 'Une réservation ne peut pas être créée déjà annulée.',
            ]);
        }

        return DB::transaction(function () use ($user, $property, $start, $end, $guests, $status) {
            // Sérialise deux demandes concurrentes sur le même bien.
            Property::whereKey($property->id)->lockForUpdate()->firstOrFail();

            if ($this->availability->overlaps($property, $start, $end)) {
                throw ValidationException::withMessages([
                    'start_date' => 'Ce bien est déjà réservé sur cette période.',
                ]);
            }

            $booking = $property->bookings()->create([
                'user_id' => $user->id,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'guests' => $guests,
                'status' => $status,
            ]);

            // Une ligne par nuit : la contrainte unique(property_id, date)
            // fait échouer tout doublon concurrent au niveau MySQL.
            $nights = [];
            for ($date = $start; $date->lessThan($end); $date = $date->addDay()) {
                $nights[] = ['property_id' => $property->id, 'date' => $date->toDateString()];
            }
            $booking->nights()->createMany($nights);

            return $booking;
        });
    }

    public function cancel(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking->update(['status' => BookingStatus::Cancelled]);

            // Libère les nuits pour les autres réservations.
            $booking->nights()->delete();
        });
    }

    public function confirm(Booking $booking): void
    {
        if ($booking->status === BookingStatus::Cancelled) {
            throw ValidationException::withMessages([
                'status' => 'Une réservation annulée ne peut pas être confirmée.',
            ]);
        }

        $booking->update(['status' => BookingStatus::Confirmed]);
    }
}
