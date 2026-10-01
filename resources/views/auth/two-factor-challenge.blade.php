{{-- Connexion, étape 2 : code de l'application d'authentification (Auth\TwoFactorChallengeController) --}}
<x-guest-layout>
    <x-slot name="title">Vérification</x-slot>

    <h1 class="text-2xl font-bold text-gray-800">Vérification en deux étapes</h1>
    <p class="text-sm text-gray-500 mt-1 mb-6">Saisissez le code à 6 chiffres affiché par votre application d'authentification.</p>

    <form method="POST" action="{{ route('two-factor.challenge') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="code" value="Code" />
            <x-text-input id="code" class="block mt-1 w-full text-center text-2xl tracking-[0.4em] font-mono" type="text" name="code" required autofocus
                          inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="000000" />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">Valider</x-primary-button>

        <p class="text-center text-sm text-gray-600">
            Téléphone perdu ? Un autre administrateur peut retirer votre code depuis « Administrateurs ».
            <a href="{{ route('login') }}" class="block mt-2 font-medium text-brand-600 hover:underline">Retour à la connexion</a>
        </p>
    </form>
</x-guest-layout>
