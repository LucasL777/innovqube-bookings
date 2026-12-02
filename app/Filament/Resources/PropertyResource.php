<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PropertyResource\Pages;
use App\Models\Property;
use Carbon\CarbonImmutable;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PropertyResource extends Resource
{
    protected static ?string $model = Property::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Catalogue';

    protected static ?string $modelLabel = 'bien';

    protected static ?string $pluralModelLabel = 'biens';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nom')
                ->required()
                ->maxLength(120),

            Forms\Components\Textarea::make('description')
                ->label('Description')
                ->required()
                ->rows(4)
                ->columnSpanFull(),

            Forms\Components\TextInput::make('price_per_night')
                ->label('Prix par nuit')
                ->numeric()
                ->required()
                ->minValue(0)
                ->step('0.01')
                ->suffix('€'),

            Forms\Components\TextInput::make('capacity')
                ->label('Capacité')
                ->numeric()
                ->required()
                ->minValue(1)
                ->maxValue(20),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('price_per_night')
                    ->label('Prix / nuit')
                    ->money('EUR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('capacity')
                    ->label('Capacité')
                    ->sortable(),

                Tables\Columns\TextColumn::make('bookings_count')
                    ->label('Réservations')
                    ->counts('bookings')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\Filter::make('disponible')
                    ->label('Disponible sur une période')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('À partir du'),
                        Forms\Components\DatePicker::make('to')->label("Jusqu'au"),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['from'] ?? null) || blank($data['to'] ?? null)) {
                            return $query;
                        }

                        $start = CarbonImmutable::parse($data['from']);
                        $end = CarbonImmutable::parse($data['to']);

                        // Même sémantique que le catalogue public.
                        return $query->whereDoesntHave('bookings', function ($booking) use ($start, $end) {
                            $booking->active()->overlapping($start, $end);
                        });
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if (blank($data['from'] ?? null) || blank($data['to'] ?? null)) {
                            return null;
                        }

                        return 'Disponible du '.$data['from'].' au '.$data['to'];
                    }),
            ])
            ->actions([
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
            'index' => Pages\ListProperties::route('/'),
            'create' => Pages\CreateProperty::route('/create'),
            'edit' => Pages\EditProperty::route('/{record}/edit'),
        ];
    }
}
