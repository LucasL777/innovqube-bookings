<div class="py-8">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-2xl font-semibold text-gray-900">Mes réservations</h1>

        @if (session('status'))
            <div class="mt-4 rounded-md bg-green-50 p-3 text-sm text-green-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="mt-6 space-y-4">
            @forelse ($bookings as $booking)
                <article wire:key="booking-{{ $booking->id }}" class="rounded-lg bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">{{ $booking->property->name }}</h2>

                            <p class="mt-1 text-sm text-gray-600">
                                Du {{ $booking->start_date->format('d/m/Y') }}
                                au {{ $booking->end_date->format('d/m/Y') }}
                                · {{ $booking->nightsCount() }} nuit(s)
                                · {{ $booking->guests }} voyageur(s)
                            </p>

                            <p class="mt-2 text-sm font-medium text-gray-900">
                                Total : {{ number_format((float) $booking->total_price, 2, ',', ' ') }} €
                            </p>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                                @class([
                                    'bg-yellow-100 text-yellow-800' => $booking->status === \App\Enums\BookingStatus::Pending,
                                    'bg-green-100 text-green-800' => $booking->status === \App\Enums\BookingStatus::Confirmed,
                                    'bg-red-100 text-red-800' => $booking->status === \App\Enums\BookingStatus::Cancelled,
                                ])">
                                {{ $booking->status->label() }}
                            </span>

                            @can('cancel', $booking)
                                <button
                                    type="button"
                                    wire:click="cancel({{ $booking->id }})"
                                    wire:confirm="Annuler cette réservation ?"
                                    class="inline-flex items-center rounded-md border border-red-200 bg-white px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-50"
                                >
                                    Annuler
                                </button>
                            @endcan
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-lg bg-white p-10 text-center shadow-sm">
                    <p class="font-medium text-gray-700">Vous n'avez aucune réservation.</p>
                    <p class="mt-1 text-sm text-gray-500">
                        <a href="{{ route('properties.index') }}" class="text-indigo-600 hover:underline">
                            Découvrir les biens disponibles
                        </a>
                    </p>
                </div>
            @endforelse
        </div>
    </div>
</div>
