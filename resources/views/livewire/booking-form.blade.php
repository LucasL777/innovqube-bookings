<div class="py-8">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <a href="{{ $this->backToCatalogUrl() }}" class="text-sm font-medium text-indigo-600 hover:underline">
            ← Retour au catalogue
        </a>

        @if ($fromSearch)
            <p class="mt-2 inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-sm text-indigo-700">
                Période reprise de votre recherche :
                {{ \Carbon\CarbonImmutable::parse($start_date)->format('d/m/Y') }}
                →
                {{ \Carbon\CarbonImmutable::parse($end_date)->format('d/m/Y') }}
            </p>
        @endif

        <div class="mt-4 grid gap-8 lg:grid-cols-3">
            <!-- Colonne bien -->
            <div class="lg:col-span-2">
                <div class="rounded-lg bg-white p-6 shadow-sm">
                    <h1 class="text-2xl font-semibold text-gray-900">{{ $property->name }}</h1>

                    <p class="mt-3 text-sm leading-relaxed text-gray-600">
                        {{ $property->description }}
                    </p>

                    <dl class="mt-6 grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-gray-500">Tarif</dt>
                            <dd class="font-semibold text-gray-900">
                                {{ number_format((float) $property->price_per_night, 2, ',', ' ') }} € / nuit
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Capacité</dt>
                            <dd class="font-semibold text-gray-900">{{ $property->capacity }} personne(s)</dd>
                        </div>
                    </dl>
                </div>

                <form wire:submit="save" class="mt-6 rounded-lg bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900">Votre séjour</h2>

                    @if (session('status'))
                        <div class="mt-4 rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {{ session('status') }}
                        </div>
                    @endif

                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="start_date" class="block text-sm font-medium text-gray-700">Arrivée</label>
                            <input
                                id="start_date"
                                type="date"
                                wire:model.live="start_date"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                            @error('start_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="end_date" class="block text-sm font-medium text-gray-700">Départ</label>
                            <input
                                id="end_date"
                                type="date"
                                wire:model.live="end_date"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                            @error('end_date')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="guests" class="block text-sm font-medium text-gray-700">Voyageurs</label>
                            <select
                                id="guests"
                                wire:model="guests"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                @for ($i = 1; $i <= $property->capacity; $i++)
                                    <option value="{{ $i }}">{{ $i }}</option>
                                @endfor
                            </select>
                            @error('guests')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-between rounded-lg bg-gray-50 p-4">
                        <div>
                            <p class="text-sm text-gray-600">
                                {{ $this->nights }} nuit(s) × {{ number_format((float) $property->price_per_night, 2, ',', ' ') }} €
                            </p>
                            <p class="text-2xl font-bold text-gray-900">
                                {{ number_format($this->totalPrice, 2, ',', ' ') }} €
                            </p>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50"
                            wire:loading.attr="disabled"
                        >
                            Confirmer la réservation
                        </button>
                    </div>
                </form>
            </div>

            <!-- Récapitulatif -->
            <aside class="lg:col-span-1">
                <div class="rounded-lg bg-white p-6 shadow-sm">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">Récapitulatif</h2>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-600">Arrivée</dt>
                            <dd class="font-medium text-gray-900">
                                {{ $start_date !== '' ? \Carbon\CarbonImmutable::parse($start_date)->format('d/m/Y') : '—' }}
                            </dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-600">Départ</dt>
                            <dd class="font-medium text-gray-900">
                                {{ $end_date !== '' ? \Carbon\CarbonImmutable::parse($end_date)->format('d/m/Y') : '—' }}
                            </dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-600">Nuits</dt>
                            <dd class="font-medium text-gray-900">{{ $this->nights }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-gray-200 pt-3">
                            <dt class="text-gray-900">Total</dt>
                            <dd class="text-lg font-bold text-gray-900">
                                {{ number_format($this->totalPrice, 2, ',', ' ') }} €
                            </dd>
                        </div>
                    </dl>
                </div>
            </aside>
        </div>
    </div>
</div>
