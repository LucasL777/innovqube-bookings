<x-guest-layout>
    <h1 class="text-lg font-semibold text-gray-900">Mot de passe oublié</h1>
    <p class="mt-1 text-sm text-gray-600">
        Indiquez votre adresse e-mail : nous vous enverrons un lien pour choisir un nouveau mot de passe.
    </p>

    <!-- Session Status -->
    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" value="Adresse e-mail" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-6">
            <x-primary-button>
                Envoyer le lien
            </x-primary-button>
        </div>
    </form>

    <div class="mt-6 border-t border-gray-200 pt-4">
        <a href="{{ route('login') }}" class="text-sm font-medium text-indigo-600 hover:underline">
            ← Retour à la connexion
        </a>
    </div>
</x-guest-layout>
