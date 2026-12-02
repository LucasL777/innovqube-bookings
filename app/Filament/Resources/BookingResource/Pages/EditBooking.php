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
     * Toute modification de dates ou de bien repasse par les règles
     * métier : on valide avant d'écrire, jamais l'inverse.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $property = Property::findOrFail($data['property_id']);
        $status = BookingStatus::from($data['status']);
        $start = CarbonImmutable::parse($data['start_date']);
        $end = CarbonImmutable::parse($data['end_date']);

        $isCancelling = $status === BookingStatus::Cancelled;

        if (! $isCancelling
            && app(BookingAvailability::class)->overlaps($property, $start, $end, $record->id)) {
            Notification::make()
                ->danger()
                ->title('Chevauchement')
                ->body('Ce bien est déjà réservé sur cette période.')
                ->send();

            throw new Halt;
        }

        $record->update([
            'guests' => $data['guests'],
            'status' => $status,
        ]);

        if ($isCancelling) {
            app(BookingService::class)->cancel($record);
        } else {
            app(BookingService::class)->reschedule($record, $property, $start, $end);
        }

        return $record;
    }
}
