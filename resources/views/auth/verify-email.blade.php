<x-guest-layout>
    <h1 class="text-lg font-semibold text-gray-900">Vérifiez votre adresse e-mail</h1>

    <p class="mt-1 text-sm text-gray-600">
        Merci pour votre inscription. Cliquez sur le lien que nous venons d'envoyer à votre adresse
        pour activer votre compte. Si vous ne l'avez pas reçu, nous pouvons en renvoyer un.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="mt-4 rounded-md bg-green-50 p-3 text-sm text-green-800">
            Un nouveau lien de vérification vient d'être envoyé à votre adresse e-mail.
        </div>
    @endif

    <div class="mt-6 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <x-primary-button>
                Renvoyer le lien
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none">
                Se déconnecter
            </button>
        </form>
    </div>
</x-guest-layout>
