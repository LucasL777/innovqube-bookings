<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\Property;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Admin InnovQube',
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $client = User::factory()->create([
            'name' => 'Client Démo',
            'email' => 'client@example.com',
            'password' => 'password',
        ]);

        $properties = Property::factory()->count(10)->create();
        $bookings = app(BookingService::class);

        // Trois réservations à venir : le filtre de disponibilité du
        // catalogue aura de la matière. On passe par le service pour que
        // les nuits soient bien écrites dans booking_nights.
        // La première reste « en attente » pour alimenter la file de
        // validation de l'administrateur.
        foreach ($properties->take(3) as $index => $property) {
            $start = CarbonImmutable::today()->addDays(5);

            $data = [
                'start_date' => $start->toDateString(),
                'end_date' => $start->addDays(3)->toDateString(),
            ];

            if ($index > 0) {
                $data['status'] = BookingStatus::Confirmed;
            }

            $bookings->create($client, $property, $data);
        }

        // Une annulation : la période doit redevenir disponible.
        $start = CarbonImmutable::today()->addDays(20);

        $cancelled = $bookings->create($client, $properties->last(), [
            'start_date' => $start->toDateString(),
            'end_date' => $start->addDays(2)->toDateString(),
            'status' => BookingStatus::Pending,
        ]);

        $bookings->cancel($cancelled);
    }
}
