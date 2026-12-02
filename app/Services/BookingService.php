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
        $guests = (int) ($data['guests'] ?? 1);

        $this->assertValidPeriod($start, $end);

        // Contrôlé à la création seulement : un admin doit pouvoir corriger
        // une réservation passée sans être bloqué par cette règle.
        if ($start->lessThan(CarbonImmutable::today())) {
            throw ValidationException::withMessages([
                'start_date' => 'La date de début ne peut pas être dans le passé.',
            ]);
        }

        $this->assertCapacity($property, $guests);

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

            $this->assertAvailable($property, $start, $end);

            $booking = $property->bookings()->create([
                'user_id' => $user->id,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'guests' => $guests,
                'status' => $status,
            ]);

            $this->writeNights($booking);

            return $booking;
        });
    }

    /**
     * Déplace une réservation existante (changement de dates et/ou de bien).
     * La totalité des nuits est réécrite : la contrainte unique reste la
     * garantie de dernier recours.
     */
    public function reschedule(Booking $booking, Property $property, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $start = $start->startOfDay();
        $end = $end->startOfDay();

        $this->assertValidPeriod($start, $end);

        DB::transaction(function () use ($booking, $property, $start, $end) {
            Property::whereKey($property->id)->lockForUpdate()->firstOrFail();

            if ($this->availability->overlaps($property, $start, $end, $booking->id)) {
                throw ValidationException::withMessages([
                    'start_date' => 'Ce bien est déjà réservé sur cette période.',
                ]);
            }

            $nights = (int) $start->diffInDays($end);

            $booking->forceFill([
                'property_id' => $property->id,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                // Un déplacement explicite re-tarifie le séjour.
                'total_price' => $nights * (float) $property->price_per_night,
            ])->save();

            $booking->nights()->delete();
            $this->writeNights($booking);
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

    /**
     * Transitions autorisées :
     *   pending   -> confirmed | cancelled
     *   confirmed -> cancelled
     *   cancelled -> (aucune)
     *
     * On ne revient jamais en arrière : une annulation est définitive, et
     * une réservation confirmée ne redevient pas « en attente ».
     */
    public function transitionTo(Booking $booking, BookingStatus $target): void
    {
        $current = $booking->status;

        if ($current === $target) {
            return;
        }

        $allowed = match ($current) {
            BookingStatus::Pending => [BookingStatus::Confirmed, BookingStatus::Cancelled],
            BookingStatus::Confirmed => [BookingStatus::Cancelled],
            BookingStatus::Cancelled => [],
        };

        if (! in_array($target, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => "Transition impossible : {$current->label()} → {$target->label()}.",
            ]);
        }

        if ($target === BookingStatus::Cancelled) {
            $this->cancel($booking);

            return;
        }

        $this->confirm($booking);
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

    /**
     * Réécrit les nuits d'une réservation à partir de ses dates courantes.
     */
    public function writeNights(Booking $booking): void
    {
        $nights = [];
        $start = CarbonImmutable::parse($booking->start_date);

        for ($date = $start; $date->lessThan($booking->end_date); $date = $date->addDay()) {
            $nights[] = [
                'property_id' => $booking->property_id,
                'date' => $date->toDateString(),
            ];
        }

        if ($nights !== []) {
            $booking->nights()->createMany($nights);
        }
    }

    private function assertValidPeriod(CarbonImmutable $start, CarbonImmutable $end): void
    {
        if ($end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages([
                'end_date' => 'La date de fin doit être postérieure à la date de début.',
            ]);
        }
    }

    private function assertCapacity(Property $property, int $guests): void
    {
        if ($guests > $property->capacity) {
            throw ValidationException::withMessages([
                'guests' => "Ce bien accueille au maximum {$property->capacity} personne(s).",
            ]);
        }
    }

    private function assertAvailable(Property $property, CarbonImmutable $start, CarbonImmutable $end): void
    {
        if ($this->availability->overlaps($property, $start, $end)) {
            throw ValidationException::withMessages([
                'start_date' => 'Ce bien est déjà réservé sur cette période.',
            ]);
        }
    }
}
