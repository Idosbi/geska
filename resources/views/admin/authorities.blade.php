{{-- Comptes autorité : créés uniquement ici (docs/regles-et-parcours.md, sections 2 et 14) --}}
@php
    $formErrors = $errors->getBag('authority');
    $inputClass = 'block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm';
@endphp

<x-space-layout title="Comptes autorité" active="authorities">
    <div class="grid grid-cols-1 xl:grid-cols-5 gap-6 items-start">
        {{-- Liste --}}
        <section class="xl:col-span-3 space-y-4">
            @forelse ($authorities as $authority)
                <article class="bg-white rounded-2xl shadow-lg p-5 flex flex-col sm:flex-row sm:items-center gap-4" data-authority="{{ $authority->id }}">
                    <div class="w-12 h-12 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center flex-shrink-0">
                        <x-lucide name="shield-check" class="w-6 h-6" />
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-800">{{ $authority->authority_name }}</p>
                        <p class="text-sm text-gray-500 break-all">{{ $authority->email }}</p>
                        <p class="text-xs text-gray-400 mt-1">
                            <span class="font-mono">{{ $authority->authority_code }}</span> · {{ $authority->city }} ·
                            {{ $authority->declarations_count }} {{ $authority->declarations_count > 1 ? 'signalements' : 'signalement' }}
                        </p>
                    </div>
                    <form method="POST" action="{{ route('admin.authorities.destroy', $authority) }}" class="flex-shrink-0"
                          @submit.prevent="$store.confirm.submit($el, {
                              title: 'Supprimer ce compte autorité ?',
                              message: @js('« '.$authority->authority_name.' » ne pourra plus se connecter, et ses '.$authority->declarations_count.' signalements officiels seront supprimés. Cette action est irréversible.'),
                              confirmLabel: 'Supprimer',
                              danger: true,
                          })">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 rounded-xl text-gray-500 text-sm font-medium inline-flex items-center gap-1.5 hover:bg-red-50 hover:text-red-600">
                            <x-lucide name="trash-2" class="w-4 h-4" /> Supprimer
                        </button>
                    </form>
                </article>
            @empty
                <div class="bg-white rounded-2xl shadow-lg text-center py-16 text-gray-400">
                    <x-lucide name="shield" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                    <p>Aucun compte autorité</p>
                </div>
            @endforelse
        </section>

        {{-- Création --}}
        <section class="xl:col-span-2 bg-white rounded-2xl shadow-lg p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-1">Nouveau compte autorité</h2>
            <p class="text-sm text-gray-500 mb-5">Commissariat, brigade de gendarmerie... Transmettez ensuite l'email et le mot de passe au service.</p>

            <form method="POST" action="{{ route('admin.authorities.store') }}" class="space-y-4"
                  @submit.prevent="$store.confirm.submit($el, { title: 'Créer ce compte autorité ?', message: 'Ses déclarations porteront le badge « Officiel ».', confirmLabel: 'Créer le compte' })">
                @csrf
                <div>
                    <x-input-label for="authority_name" value="Nom du service *" />
                    <input id="authority_name" type="text" name="authority_name" value="{{ old('authority_name') }}" required maxlength="150"
                           class="{{ $inputClass }}" placeholder="Ex : Commissariat central de Ouagadougou">
                    <x-input-error :messages="$formErrors->get('authority_name')" class="mt-2" />
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="authority_code" value="Code *" />
                        <input id="authority_code" type="text" name="authority_code" value="{{ old('authority_code') }}" required maxlength="60"
                               class="{{ $inputClass }} font-mono" placeholder="police-ouagadougou">
                        <x-input-error :messages="$formErrors->get('authority_code')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="city" value="Ville *" />
                        <select id="city" name="city" required class="{{ $inputClass }}">
                            <option value="">Sélectionner</option>
                            @foreach (config('geska.cities') as $city)
                                <option value="{{ $city }}" @selected(old('city') === $city)>{{ $city }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$formErrors->get('city')" class="mt-2" />
                    </div>
                </div>
                <div>
                    <x-input-label for="email" value="Email de connexion *" />
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="190" class="{{ $inputClass }}">
                    <x-input-error :messages="$formErrors->get('email')" class="mt-2" />
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="password" value="Mot de passe *" />
                        <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $inputClass }}">
                        <x-input-error :messages="$formErrors->get('password')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="password_confirmation" value="Confirmation *" />
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="{{ $inputClass }}">
                    </div>
                </div>
                <x-primary-button class="w-full">
                    <x-lucide name="plus" class="w-4 h-4" /> Créer le compte
                </x-primary-button>
            </form>
        </section>
    </div>
</x-space-layout>
