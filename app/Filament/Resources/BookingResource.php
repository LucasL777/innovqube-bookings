<?php

namespace App\Filament\Resources;

use App\Enums\BookingStatus;
use App\Filament\Actions\BookingActions;
use App\Filament\Resources\BookingResource\Pages;
use App\Models\Booking;
use App\Models\Property;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Réservations';

    protected static ?string $modelLabel = 'réservation';

    protected static ?string $pluralModelLabel = 'réservations';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('user_id')
                ->label('Client')
                ->relationship('user', 'name')
                ->searchable()
                ->preload()
                ->required(),

            Forms\Components\Select::make('property_id')
                ->label('Bien')
                ->relationship('property', 'name')
                ->searchable()
                ->preload()
                ->required(),

            Forms\Components\DatePicker::make('start_date')
                ->label('Arrivée')
                ->required(),

            Forms\Components\DatePicker::make('end_date')
                ->label('Départ')
                ->required()
                ->rules(['after:start_date']),

            Forms\Components\TextInput::make('guests')
                ->label('Voyageurs')
                ->numeric()
                ->required()
                ->minValue(1)
                ->default(1),

            Forms\Components\Select::make('status')
                ->label('Statut')
                ->options(collect(BookingStatus::cases())->mapWithKeys(
                    fn (BookingStatus $status) => [$status->value => $status->label()]
                ))
                ->default(BookingStatus::Pending->value)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('start_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Client')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('property.name')
                    ->label('Bien')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('start_date')
                    ->label('Arrivée')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('end_date')
                    ->label('Départ')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('guests')
                    ->label('Pers.')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('total_price')
                    ->label('Total')
                    ->money('EUR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(fn (BookingStatus $state) => $state->label())
                    ->color(fn (BookingStatus $state) => $state->color()),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options(collect(BookingStatus::cases())->mapWithKeys(
                        fn (BookingStatus $status) => [$status->value => $status->label()]
                    )),

                Tables\Filters\SelectFilter::make('property')
                    ->label('Bien')
                    ->relationship('property', 'name')
                    ->searchable(),

                Tables\Filters\SelectFilter::make('user')
                    ->label('Client')
                    ->relationship('user', 'name')
                    ->searchable(),
            ])
            ->actions([
                BookingActions::confirm(),
                BookingActions::refuse(),
                Tables\Actions\EditAction::make()->label('Modifier'),
                Tables\Actions\DeleteAction::make()->label('Supprimer'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('Supprimer la sélection'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
            'create' => Pages\CreateBooking::route('/create'),
            'edit' => Pages\EditBooking::route('/{record}/edit'),
        ];
    }
}
