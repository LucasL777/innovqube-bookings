<?php

namespace App\Livewire;

use App\Models\Property;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class PropertyCatalog extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function updating(mixed $property, mixed $value): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'from', 'to');
        $this->resetPage();
    }

    /**
     * Lien vers le formulaire de réservation en conservant la période
     * filtrée : l'utilisateur ne doit pas avoir à la ressaisir.
     */
    public function bookingUrl(Property $property): string
    {
        return route('properties.book', array_filter([
            'property' => $property->id,
            'from' => $this->from !== '' ? $this->from : null,
            'to' => $this->to !== '' ? $this->to : null,
        ]));
    }

    /**
     * Retourne la plage demandée, ou null si elle est incomplète/invalide.
     * On ne veut pas d'erreur si l'utilisateur saisit n'importe quoi.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    private function dateRange(): ?array
    {
        if ($this->from === '' || $this->to === '') {
            return null;
        }

        try {
            $start = CarbonImmutable::parse($this->from)->startOfDay();
            $end = CarbonImmutable::parse($this->to)->startOfDay();
        } catch (\Throwable) {
            return null;
        }

        if ($end->lessThanOrEqualTo($start)) {
            return null;
        }

        return [$start, $end];
    }

    public function render(): View
    {
        $range = $this->dateRange();

        $properties = Property::query()
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';

                $query->where(function ($query) use ($term) {
                    $query->where('name', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            // Miroir exact de la règle d'overlap : aucun séjour actif
            // ne doit chevaucher la plage demandée.
            ->when($range !== null, function ($query) use ($range) {
                [$start, $end] = $range;

                $query->whereDoesntHave('bookings', function ($booking) use ($start, $end) {
                    $booking->active()->overlapping($start, $end);
                });
            })
            ->orderBy('name')
            ->paginate(9);

        return view('livewire.property-catalog', [
            'properties' => $properties,
            'range' => $range,
        ]);
    }
}
