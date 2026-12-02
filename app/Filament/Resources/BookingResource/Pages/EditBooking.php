<?php

namespace App\Filament\Resources\BookingResource\Pages;

use App\Enums\BookingStatus;
use App\Filament\Resources\BookingResource;
use App\Models\Property;
use App\Services\BookingAvailability;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditBooking extends EditRecord
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->label('Supprimer'),
        ];
    }

    /**
     * Toute modification de dates, de bien ou de statut repasse par le
     * service : on valide avant d'écrire, jamais l'inverse.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $property = Property::findOrFail($data['property_id']);
        $target = BookingStatus::from($data['status']);
        $start = CarbonImmutable::parse($data['start_date']);
        $end = CarbonImmutable::parse($data['end_date']);

        $service = app(BookingService::class);

        // Refus / annulation : le statut seul compte, les dates sont
        // libérées par le service.
        if ($target === BookingStatus::Cancelled) {
            try {
                $service->transitionTo($record, BookingStatus::Cancelled);
            } catch (ValidationException $exception) {
                $this->fail($exception);
            }

            $record->update(['guests' => $data['guests']]);

            return $record;
        }

        // Validation des dates AVANT toute écriture.
        if (app(BookingAvailability::class)->overlaps($property, $start, $end, $record->id)) {
            Notification::make()
                ->danger()
                ->title('Chevauchement')
                ->body('Ce bien est déjà réservé sur cette période.')
                ->send();

            throw new Halt;
        }

        try {
            $service->transitionTo($record, $target);
        } catch (ValidationException $exception) {
            $this->fail($exception);
        }

        $record->update(['guests' => $data['guests']]);

        $service->reschedule($record, $property, $start, $end);

        return $record;
    }

    /**
     * @throws Halt
     */
    private function fail(ValidationException $exception): never
    {
        Notification::make()
            ->danger()
            ->title('Modification impossible')
            ->body(collect($exception->errors())->flatten()->first() ?? 'Transition non autorisée.')
            ->send();

        throw new Halt;
    }
}
