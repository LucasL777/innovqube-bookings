<x-guest-layout>
    <h1 class="text-lg font-semibold text-gray-900">Confirmation requise</h1>

    <p class="mt-1 text-sm text-gray-600">
        Cette zone est protégée. Confirmez votre mot de passe pour continuer.
    </p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" value="Mot de passe" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-6">
            <a href="{{ route('properties.index') }}" class="text-sm text-gray-600 hover:underline">
                Annuler
            </a>

            <x-primary-button>
                Confirmer
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
