<x-guest-layout>
    <x-slot name="title">Nouveau mot de passe</x-slot>

    <h1 class="text-2xl font-bold text-gray-800">Nouveau mot de passe</h1>
    <p class="text-sm text-gray-500 mt-1 mb-6">Saisissez le code reçu par email, puis votre nouveau mot de passe.</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" value="Adresse email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $email)" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="code" value="Code à 6 chiffres" />
            <x-text-input id="code" class="block mt-1 w-full tracking-[0.5em] text-center text-lg font-semibold" type="text" name="code" :value="old('code')"
                required autofocus inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Nouveau mot de passe (8 caractères minimum)" />
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirmer le nouveau mot de passe" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">Changer mon mot de passe</x-primary-button>

        <p class="text-center text-sm">
            <a href="{{ route('password.request') }}" class="text-brand-600 hover:underline">Recevoir un nouveau code</a>
        </p>
    </form>
</x-guest-layout>
