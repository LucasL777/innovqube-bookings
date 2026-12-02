<?php

namespace App\Filament\Actions;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\BookingService;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\Action;
use Illuminate\Validation\ValidationException;

/**
 * Actions de modération partagées entre la ressource Réservations et le
 * tableau de bord : une seule définition, donc un seul comportement.
 */
class BookingActions
{
    public static function confirm(): Action
    {
        return Action::make('confirm')
            ->label('Valider')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Valider la réservation')
            ->modalDescription('Le séjour sera confirmé et la période restera bloquée.')
            ->modalSubmitActionLabel('Valider')
            ->visible(fn (Booking $record): bool => $record->status === BookingStatus::Pending)
            ->action(fn (Booking $record) => self::apply($record, BookingStatus::Confirmed, 'Réservation validée'));
    }

    public static function refuse(): Action
    {
        return Action::make('refuse')
            ->label('Refuser')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Refuser la réservation')
            ->modalDescription('La réservation sera annulée et la période redeviendra disponible.')
            ->modalSubmitActionLabel('Refuser')
            ->visible(fn (Booking $record): bool => $record->status !== BookingStatus::Cancelled)
            ->action(fn (Booking $record) => self::apply($record, BookingStatus::Cancelled, 'Réservation refusée', danger: true));
    }

    private static function apply(Booking $booking, BookingStatus $target, string $success, bool $danger = false): void
    {
        try {
            app(BookingService::class)->transitionTo($booking, $target);
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title('Action impossible')
                ->body(collect($exception->errors())->flatten()->first() ?? 'Transition non autorisée.')
                ->send();

            return;
        }

        $notification = Notification::make()
            ->title($success)
            ->body($booking->property?->name ?? '');

        $danger ? $notification->danger() : $notification->success();

        $notification->send();
    }
}
