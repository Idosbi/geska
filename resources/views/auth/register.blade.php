<x-guest-layout>
    <x-slot name="title">Créer un compte</x-slot>

    <h1 class="text-2xl font-bold text-gray-800">Créer un compte</h1>
    <p class="text-sm text-gray-500 mt-1 mb-6">Déclarez vos objets perdus, trouvés ou qui vous appartiennent.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div class="grid grid-cols-2 gap-4">
            <div>
                <x-input-label for="last_name" value="Nom" />
                <x-text-input id="last_name" class="block mt-1 w-full" type="text" name="last_name" :value="old('last_name')" required autofocus autocomplete="family-name" />
                <x-input-error :messages="$errors->get('last_name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="first_name" value="Prénom" />
                <x-text-input id="first_name" class="block mt-1 w-full" type="text" name="first_name" :value="old('first_name')" required autocomplete="given-name" />
                <x-input-error :messages="$errors->get('first_name')" class="mt-2" />
            </div>
        </div>

        <div>
            <x-input-label for="city" value="Ville" />
            <select id="city" name="city" required class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Sélectionner</option>
                @foreach (config('geska.cities') as $city)
                    <option value="{{ $city }}" @selected(old('city') === $city)>{{ $city }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('city')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="phone" value="Téléphone" />
            <x-text-input id="phone" class="block mt-1 w-full" type="tel" name="phone" :value="old('phone')" required autocomplete="tel" placeholder="70 00 00 00" />
            <label class="inline-flex items-center gap-2 mt-2 text-sm text-gray-600">
                <input type="checkbox" name="phone_is_whatsapp" value="1" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500" @checked(old('phone_is_whatsapp'))>
                Ce numéro est sur WhatsApp
            </label>
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" value="Adresse email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Mot de passe (8 caractères minimum)" />
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirmer le mot de passe" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">Créer mon compte</x-primary-button>

        <p class="text-center text-sm text-gray-600">
            Déjà inscrit ?
            <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:underline">Se connecter</a>
        </p>
    </form>
</x-guest-layout>
