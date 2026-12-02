<?php

namespace App\Services;

use App\Models\Property;
use Carbon\CarbonInterface;

class BookingAvailability
{
    /**
     * Un séjour occupe l'intervalle semi-ouvert [start, end).
     * Deux séjours se chevauchent si et seulement si :
     *   existant.start < nouveau.end  ET  existant.end > nouveau.start
     *
     * Les bornes sont strictes : un départ et une arrivée le même jour
     * sont compatibles (séjours dos à dos).
     *
     * Seuls les statuts bloquants sont considérés : une réservation
     * annulée libère la période.
     *
     * La sémantique vit dans les scopes du modèle Booking (active /
     * overlapping) afin qu'elle soit identique partout : ici, dans le
     * catalogue et dans les filtres Filament.
     */
    public function overlaps(
        Property $property,
        CarbonInterface $start,
        CarbonInterface $end,
        ?int $ignoreBookingId = null,
    ): bool {
        return $property->bookings()
            ->active()
            ->overlapping($start, $end)
            ->when($ignoreBookingId, fn ($query) => $query->whereKeyNot($ignoreBookingId))
            ->exists();
    }
}
