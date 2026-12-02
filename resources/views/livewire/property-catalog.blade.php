<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Nos biens</h1>
                <p class="mt-1 text-sm text-gray-600">
                    {{ $properties->total() }} bien(s) disponible(s)
                    @if ($range)
                        du {{ $range[0]->format('d/m/Y') }} au {{ $range[1]->format('d/m/Y') }}
                    @endif
                </p>
            </div>
        </div>

        <!-- Filtres -->
        <div class="mt-6 grid gap-4 rounded-lg bg-white p-4 shadow-sm sm:grid-cols-3">
            <div>
                <label for="search" class="block text-sm font-medium text-gray-700">Recherche</label>
                <input
                    id="search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Villa, ville, mot-clé…"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>

            <div>
                <label for="from" class="block text-sm font-medium text-gray-700">Arrivée</label>
                <input
                    id="from"
                    type="date"
                    wire:model.live="from"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>

            <div>
                <label for="to" class="block text-sm font-medium text-gray-700">Départ</label>
                <input
                    id="to"
                    type="date"
                    wire:model.live="to"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>
        </div>

        @if ($search !== '' || $from !== '' || $to !== '')
            <div class="mt-2 flex items-center gap-3 text-sm text-gray-600">
                <span>Filtres actifs</span>
                <button type="button" wire:click="clearFilters" class="font-medium text-indigo-600 hover:underline">
                    Réinitialiser
                </button>
            </div>
        @endif

        <!-- Liste -->
        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($properties as $property)
                <article wire:key="property-{{ $property->id }}" class="flex flex-col rounded-lg bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-900">{{ $property->name }}</h2>

                    <p class="mt-2 flex-1 text-sm leading-relaxed text-gray-600">
                        {{ \Illuminate\Support\Str::limit($property->description, 130) }}
                    </p>

                    <div class="mt-4 flex items-end justify-between">
                        <div>
                            <p class="text-xl font-bold text-gray-900">
                                {{ number_format((float) $property->price_per_night, 0, ',', ' ') }} €
                            </p>
                            <p class="text-xs text-gray-500">
                                par nuit · {{ $property->capacity }} personne(s)
                            </p>
                        </div>

                        <a
                            href="{{ url('/properties/'.$property->id.'/book') }}"
                            class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500"
                        >
                            Réserver
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-lg bg-white p-10 text-center shadow-sm">
                    <p class="text-gray-700 font-medium">Aucun bien ne correspond à votre recherche.</p>
                    <p class="mt-1 text-sm text-gray-500">Essayez d'élargir les dates ou de retirer des filtres.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $properties->links() }}
        </div>
    </div>
</div>
