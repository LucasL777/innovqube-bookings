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

    /** @var array{0: CarbonImmutable, 1: CarbonImmutable}|null */
    private ?array $range = null;

    private ?string $dateError = null;

    private bool $rangeComputed = false;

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
     * Aucune date n'est transmise si le filtre est invalide.
     */
    public function bookingUrl(Property $property): string
    {
        $this->computeRange();

        return route('properties.book', array_filter([
            'property' => $property->id,
            'from' => $this->range ? $this->range[0]->toDateString() : null,
            'to' => $this->range ? $this->range[1]->toDateString() : null,
        ]));
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        if ($value === '' || strlen($value) > 10) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Valide la plage et la mémorise pour la requête en cours.
     * Un filtre invalide n'est jamais appliqué : le message d'erreur
     * explique à l'utilisateur quoi corriger, et la liste reste complète.
     */
    private function computeRange(): void
    {
        if ($this->rangeComputed) {
            return;
        }

        $this->rangeComputed = true;

        $from = $this->parseDate($this->from);
        $to = $this->parseDate($this->to);

        if ($this->from !== '' && $from === null) {
            $this->dateError = "La date d'arrivée n'est pas valide.";

            return;
        }

        if ($this->to !== '' && $to === null) {
            $this->dateError = "La date de départ n'est pas valide.";

            return;
        }

        if ($from !== null && $from->lessThan(CarbonImmutable::today())) {
            $this->dateError = "La date d'arrivée ne peut pas être dans le passé.";

            return;
        }

        if ($from !== null && $to !== null && $to->lessThanOrEqualTo($from)) {
            $this->dateError = "La date de départ doit être postérieure à la date d'arrivée.";

            return;
        }

        if ($from !== null && $to !== null) {
            $this->range = [$from, $to];
        }
    }

    public function render(): View
    {
        $this->computeRange();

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
            ->when($this->range !== null, function ($query) {
                [$start, $end] = $this->range;

                $query->whereDoesntHave('bookings', function ($booking) use ($start, $end) {
                    $booking->active()->overlapping($start, $end);
                });
            })
            ->orderBy('name')
            ->paginate(9);

        return view('livewire.property-catalog', [
            'properties' => $properties,
            'range' => $this->range,
            'dateError' => $this->dateError,
        ]);
    }
}
