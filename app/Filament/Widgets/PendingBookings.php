<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Actions\BookingActions;
use App\Models\Booking;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

/**
 * File d'attente de validation affichée sur le tableau de bord : c'est le
 * premier écran utile d'un administrateur.
 */
class PendingBookings extends BaseWidget
{
    protected static ?string $heading = 'Réservations à valider';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Booking::query()
                    ->where('status', BookingStatus::Pending)
                    ->with(['user', 'property'])
            )
            ->defaultSort('start_date')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Client'),

                Tables\Columns\TextColumn::make('property.name')
                    ->label('Bien'),

                Tables\Columns\TextColumn::make('start_date')
                    ->label('Arrivée')
                    ->date('d/m/Y'),

                Tables\Columns\TextColumn::make('end_date')
                    ->label('Départ')
                    ->date('d/m/Y'),

                Tables\Columns\TextColumn::make('total_price')
                    ->label('Total')
                    ->money('EUR'),
            ])
            ->actions([
                BookingActions::confirm(),
                BookingActions::refuse(),
            ])
            ->emptyStateHeading('Aucune réservation en attente')
            ->emptyStateDescription('Toutes les demandes ont été traitées.')
            ->paginated(false);
    }
}
