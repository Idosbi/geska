<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        {{-- Provisoire : formulaire Breeze adapté aux champs GesKa, refait à l'étape "authentification" --}}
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

        <div class="mt-4">
            <x-input-label for="city" value="Ville" />
            <select id="city" name="city" required class="block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Sélectionner</option>
                @foreach (config('geska.cities') as $city)
                    <option value="{{ $city }}" @selected(old('city') === $city)>{{ $city }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('city')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="phone" value="Téléphone" />
            <x-text-input id="phone" class="block mt-1 w-full" type="tel" name="phone" :value="old('phone')" required autocomplete="tel" placeholder="+226 XX XX XX XX" />
            <label class="inline-flex items-center gap-2 mt-2 text-sm text-gray-600">
                <input type="checkbox" name="phone_is_whatsapp" value="1" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500" @checked(old('phone_is_whatsapp'))>
                Ce numéro est sur WhatsApp
            </label>
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
