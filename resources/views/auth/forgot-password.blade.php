<x-guest-layout>
    <x-slot name="title">Mot de passe oublié</x-slot>

    <h1 class="text-2xl font-bold text-gray-800">Mot de passe oublié</h1>
    <p class="text-sm text-gray-500 mt-1 mb-6">
        Indiquez l'adresse email de votre compte : nous vous enverrons un code à 6 chiffres pour choisir un nouveau mot de passe.
    </p>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Adresse email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">Recevoir un code</x-primary-button>

        <p class="text-center text-sm">
            <a href="{{ route('login') }}" class="text-gray-500 hover:text-gray-700">← Retour à la connexion</a>
        </p>
    </form>
</x-guest-layout>
