{{-- Modifier mon profil : nom, prénom et ville uniquement (email et téléphone : Gérer mon compte) --}}
<x-space-layout title="Modifier mon profil">
    <div class="max-w-xl mx-auto bg-white rounded-2xl shadow-lg p-6 md:p-8">
        <h2 class="text-xl font-bold text-gray-800 mb-1">Modifier mon profil</h2>
        <p class="text-gray-500 text-sm mb-6">Votre nom apparaît sur vos déclarations et vos avis.</p>

        <form method="POST" action="{{ route('citizen.profile.update') }}" class="space-y-5"
              x-data @submit.prevent="$store.confirm.submit($el, {
                  title: 'Enregistrer les modifications ?',
                  message: 'Vos informations personnelles seront mises à jour.',
                  confirmLabel: 'Enregistrer',
              })">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="last_name" value="Nom" />
                    <x-text-input id="last_name" name="last_name" class="block mt-1 w-full" :value="old('last_name', $user->last_name)" required autocomplete="family-name" />
                    <x-input-error :messages="$errors->get('last_name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="first_name" value="Prénom" />
                    <x-text-input id="first_name" name="first_name" class="block mt-1 w-full" :value="old('first_name', $user->first_name)" required autocomplete="given-name" />
                    <x-input-error :messages="$errors->get('first_name')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="city" value="Ville" />
                <select id="city" name="city" required class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @foreach (config('geska.cities') as $city)
                        <option value="{{ $city }}" @selected(old('city', $user->city) === $city)>{{ $city }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('city')" class="mt-2" />
            </div>

            <p class="text-sm text-gray-500 flex items-start gap-2">
                <x-lucide name="info" class="w-4 h-4 mt-0.5 flex-shrink-0 text-gray-400" />
                <span>Pour changer votre email ou votre téléphone, rendez-vous dans
                    <a href="{{ route('citizen.account') }}" class="text-brand-600 font-medium hover:underline">Gérer mon compte</a>.</span>
            </p>

            <div class="flex flex-col-reverse sm:flex-row gap-3 pt-2">
                <a href="{{ route('citizen.profile') }}" class="flex-1 py-3 rounded-xl border border-gray-300 text-gray-600 font-semibold hover:bg-gray-50 text-center">Annuler</a>
                <x-primary-button class="flex-1"><x-lucide name="save" class="w-4 h-4" /> Enregistrer</x-primary-button>
            </div>
        </form>
    </div>
</x-space-layout>
