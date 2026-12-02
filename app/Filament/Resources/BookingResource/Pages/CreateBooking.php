<?php

namespace App\Filament\Resources\BookingResource\Pages;

use App\Filament\Resources\BookingResource;
use App\Models\Property;
use App\Models\User;
use App\Services\BookingService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateBooking extends CreateRecord
{
    protected static string $resource = BookingResource::class;

    /**
     * L'admin passe par le même service que le client : la règle
     * d'anti-chevauchement ne peut pas être contournée depuis le panel.
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(BookingService::class)->create(
                User::findOrFail($data['user_id']),
                Property::findOrFail($data['property_id']),
                $data,
            );
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title('Réservation impossible')
                ->body(collect($exception->errors())->flatten()->first() ?? 'Données invalides.')
                ->send();

            throw new Halt;
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
