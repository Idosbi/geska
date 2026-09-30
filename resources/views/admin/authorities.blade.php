{{-- Comptes autorité : créés uniquement ici (docs/regles-et-parcours.md, sections 2 et 14) --}}
@php
    $formErrors = $errors->getBag('authority');
    $editErrors = $errors->getBag('authorityEdit');
    // Modification refusée : la fenêtre se rouvre avec la saisie
    $reopen = $editErrors->any() && old('user_id') ? [
        'id' => (int) old('user_id'), 'authority_name' => old('authority_name'), 'authority_code' => old('authority_code'), 'city' => old('city'),
    ] : null;
    $inputClass = 'block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm';
@endphp

<x-space-layout title="Comptes autorité" active="authorities">
    <div class="grid grid-cols-1 xl:grid-cols-5 gap-6 items-start"
         x-data="{
             edit: @js($reopen ?? ['id' => null, 'authority_name' => '', 'authority_code' => '', 'city' => '']),
             open: @js((bool) $reopen),
             action: @js(route('admin.authorities.update', '__ID__')),
         }">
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
                    <button type="button" data-edit-authority="{{ $authority->id }}"
                            @click="edit = @js(['id' => $authority->id, 'authority_name' => $authority->authority_name, 'authority_code' => $authority->authority_code, 'city' => $authority->city]); open = true"
                            class="px-4 py-2 rounded-xl text-gray-600 text-sm font-medium inline-flex items-center gap-1.5 hover:bg-gray-100 flex-shrink-0">
                        <x-lucide name="pencil" class="w-4 h-4" /> Modifier
                    </button>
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

        {{-- Fenêtre « Modifier » (une seule pour la page) : identité officielle du service --}}
        <div x-show="open" x-transition.opacity style="display: none" @keydown.escape.window="open = false"
             class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="open = false" role="dialog" aria-modal="true">
            <form method="POST" :action="action.replace('__ID__', edit.id)" class="bg-white rounded-2xl shadow-2xl max-w-md w-full"
                  @submit.prevent="$store.confirm.submit($el, { title: 'Modifier ce compte autorité ?', message: 'Le nouveau nom apparaîtra sur tous ses signalements officiels.', confirmLabel: 'Enregistrer' })">
                @csrf
                @method('PATCH')
                <input type="hidden" name="user_id" :value="edit.id">
                <div class="p-6 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-gray-800">Modifier le compte autorité</h2>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <x-input-label for="edit_authority_name" value="Nom du service *" />
                        <input id="edit_authority_name" type="text" name="authority_name" x-model="edit.authority_name" required maxlength="150" class="{{ $inputClass }}">
                        <x-input-error :messages="$editErrors->get('authority_name')" class="mt-2" />
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="edit_authority_code" value="Code *" />
                            <input id="edit_authority_code" type="text" name="authority_code" x-model="edit.authority_code" required maxlength="60" class="{{ $inputClass }} font-mono">
                            <x-input-error :messages="$editErrors->get('authority_code')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="edit_city" value="Ville *" />
                            <select id="edit_city" name="city" x-model="edit.city" required class="{{ $inputClass }}">
                                @foreach (config('geska.cities') as $city)
                                    <option value="{{ $city }}">{{ $city }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$editErrors->get('city')" class="mt-2" />
                        </div>
                    </div>
                    <p class="text-xs text-gray-500">L'email, le mot de passe, le logo et le téléphone sont gérés par le service lui-même.</p>
                </div>
                <div class="px-6 pb-6 flex gap-3">
                    <button type="button" @click="open = false" class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">Annuler</button>
                    <button type="submit" class="flex-1 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</x-space-layout>
