<?php

namespace App\Livewire;

use App\Models\Property;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class BookingForm extends Component
{
    public Property $property;

    public string $start_date = '';

    public string $end_date = '';

    public int $guests = 1;

    /** La période a-t-elle été reprise du filtre du catalogue ? */
    public bool $fromSearch = false;

    public ?string $originFrom = null;

    public ?string $originTo = null;

    public function mount(Property $property): void
    {
        $this->property = $property;

        // On reprend la plage choisie dans le catalogue (query string),
        // sinon on propose un séjour par défaut de deux nuits.
        $from = $this->parseDate(request()->query('from'));
        $to = $this->parseDate(request()->query('to'));

        $start = $from ?? CarbonImmutable::today()->addDay();
        $end = $to ?? $start->addDays(2);

        if ($end->lessThanOrEqualTo($start)) {
            $end = $start->addDays(2);
        }

        $this->start_date = $start->toDateString();
        $this->end_date = $end->toDateString();

        $this->fromSearch = $from !== null && $to !== null;
        $this->originFrom = $from?->toDateString();
        $this->originTo = $to?->toDateString();
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '' || strlen($value) > 10) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    public function backToCatalogUrl(): string
    {
        return route('properties.index', array_filter([
            'from' => $this->originFrom,
            'to' => $this->originTo,
        ]));
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'guests' => ['required', 'integer', 'min:1', 'max:'.$this->property->capacity],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'start_date.required' => "Indiquez une date d'arrivée.",
            'start_date.after_or_equal' => "La date d'arrivée ne peut pas être dans le passé.",
            'end_date.required' => 'Indiquez une date de départ.',
            'end_date.after' => "La date de départ doit être postérieure à la date d'arrivée.",
            'guests.max' => "Ce bien accueille au maximum {$this->property->capacity} personne(s).",
        ];
    }

    #[Computed]
    public function nights(): int
    {
        if ($this->start_date === '' || $this->end_date === '') {
            return 0;
        }

        try {
            $start = CarbonImmutable::parse($this->start_date)->startOfDay();
            $end = CarbonImmutable::parse($this->end_date)->startOfDay();
        } catch (\Throwable) {
            return 0;
        }

        return max(0, (int) $start->diffInDays($end));
    }

    #[Computed]
    public function totalPrice(): float
    {
        return $this->nights * (float) $this->property->price_per_night;
    }

    public function save(BookingService $service)
    {
        $this->validate();

        try {
            $service->create(Auth::user(), $this->property, [
                'start_date' => $this->start_date,
                'end_date' => $this->end_date,
                'guests' => $this->guests,
            ]);
        } catch (ValidationException $exception) {
            // La règle métier (chevauchement, capacité…) remonte dans le
            // formulaire comme une erreur de champ classique.
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return null;
        }

        session()->flash('status', 'Réservation enregistrée.');

        return redirect()->route('bookings.index');
    }

    public function render(): View
    {
        return view('livewire.booking-form');
    }
}
