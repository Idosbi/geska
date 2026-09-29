<x-guest-layout>
    <x-slot name="title">Connexion</x-slot>

    <h1 class="text-2xl font-bold text-gray-800">Connexion</h1>
    <p class="text-sm text-gray-500 mt-1 mb-6">Citoyens, autorités et administrateurs : un seul accès.</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="login" value="Email ou numéro de téléphone" />
            <x-text-input id="login" class="block mt-1 w-full" type="text" name="login" :value="old('login')" required autofocus autocomplete="username" placeholder="vous@exemple.com ou 70 00 00 00" />
            <x-input-error :messages="$errors->get('login')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Mot de passe" />
                <a class="text-sm text-brand-600 hover:underline" href="{{ route('password.request') }}">Mot de passe oublié ?</a>
            </div>
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="inline-flex items-center gap-2">
            <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-brand-600 shadow-sm focus:ring-brand-500" name="remember">
            <span class="text-sm text-gray-600">Rester connecté</span>
        </label>

        <x-primary-button class="w-full">Se connecter</x-primary-button>

        <p class="text-center text-sm text-gray-600">
            Pas encore de compte ?
            <a href="{{ route('register') }}" class="font-medium text-brand-600 hover:underline">Créer un compte</a>
        </p>
    </form>
</x-guest-layout>
