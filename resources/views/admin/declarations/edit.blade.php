{{--
    Admin : corriger une déclaration (docs/regles-et-parcours.md, section 14).
    Le numéro et le type restent figés ; les champs suivent la catégorie et le type
    (pièce d'identité : lieu et date seulement ; C'est à moi : ni lieu ni date).
--}}
@use('App\Enums\Category')
@use('App\Enums\DeclarationType')

@php
    $d = $declaration;
    $isIdDocument = $d->category === Category::IdDocument;
    $isMine = $d->type === DeclarationType::Mine;
    $input = 'block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500';
@endphp

<x-space-layout title="Modifier la déclaration" active="declarations">
    <div class="max-w-2xl">
        <a href="{{ route('admin.declarations.show', $d) }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-6">
            <x-lucide name="chevron-left" class="w-4 h-4" /> {{ $d->title }}
        </a>

        <form method="POST" action="{{ route('admin.declarations.update', $d) }}" enctype="multipart/form-data"
              class="bg-white rounded-2xl shadow-lg p-6 md:p-8 space-y-5"
              @submit.prevent="$store.confirm.submit($el, { title: 'Enregistrer ces corrections ?', message: 'Le déclarant sera prévenu, et la modification inscrite dans l\'historique de l\'objet.', confirmLabel: 'Enregistrer' })">
            @csrf
            @method('PATCH')

            <div class="rounded-xl bg-gray-50 border border-gray-100 p-4 text-sm grid sm:grid-cols-2 gap-2">
                <p><span class="text-gray-500">Type :</span> <span class="font-medium text-gray-800">{{ $d->type->label() }}</span></p>
                <p><span class="text-gray-500">Catégorie :</span> <span class="font-medium text-gray-800">{{ $d->categoryLabel() }}</span></p>
                @if ($d->identifier)
                    <p class="sm:col-span-2"><span class="text-gray-500">{{ $d->identifierLabel() }} :</span> <span class="font-mono font-semibold text-gray-800">{{ $d->identifier }}</span></p>
                @endif
                <p class="sm:col-span-2 text-xs text-gray-400">Le numéro et le type ne se modifient pas (anti-fraude, rapprochements).</p>
            </div>

            @unless ($isIdDocument)
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="brand" value="Marque *" />
                        <input id="brand" type="text" name="brand" value="{{ old('brand', $d->brand) }}" required maxlength="60" class="{{ $input }}">
                        <x-input-error :messages="$errors->get('brand')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="model" :value="'Modèle'.($d->type === DeclarationType::Found ? '' : ' *')" />
                        <input id="model" type="text" name="model" value="{{ old('model', $d->model) }}" @required($d->type !== DeclarationType::Found) maxlength="100" class="{{ $input }}">
                        <x-input-error :messages="$errors->get('model')" class="mt-2" />
                    </div>
                </div>
                <div>
                    <x-input-label for="description" value="Description" />
                    <textarea id="description" name="description" rows="4" maxlength="2000" class="{{ $input }} resize-none">{{ old('description', $d->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="photo" value="Remplacer la photo" />
                    <div class="flex items-center gap-4 mt-1">
                        @if ($d->photoUrl())
                            <img src="{{ $d->photoUrl() }}" alt="" class="w-16 h-16 rounded-xl object-cover border border-gray-200">
                        @endif
                        <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                               class="text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-brand-50 file:text-brand-700 file:font-medium">
                    </div>
                    <x-input-error :messages="$errors->get('photo')" class="mt-2" />
                </div>
            @endunless

            @unless ($isMine)
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="event_date" value="Date *" />
                        <input id="event_date" type="date" name="event_date" value="{{ old('event_date', $d->event_date?->toDateString()) }}" max="{{ now()->toDateString() }}" required class="{{ $input }}">
                        <x-input-error :messages="$errors->get('event_date')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="city" value="Ville *" />
                        <select id="city" name="city" required class="{{ $input }}">
                            @foreach (config('geska.cities') as $city)
                                <option value="{{ $city }}" @selected(old('city', $d->city) === $city)>{{ $city }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('city')" class="mt-2" />
                    </div>
                </div>
                <div>
                    <x-input-label for="location" value="Lieu *" />
                    <input id="location" type="text" name="location" value="{{ old('location', $d->location) }}" required maxlength="190" class="{{ $input }}">
                    <x-input-error :messages="$errors->get('location')" class="mt-2" />
                </div>
            @endunless

            <div class="flex flex-col-reverse sm:flex-row gap-3 pt-2">
                <a href="{{ route('admin.declarations.show', $d) }}" class="flex-1 py-3 rounded-xl border border-gray-300 text-gray-600 font-semibold hover:bg-gray-50 text-center">Annuler</a>
                <x-primary-button class="flex-1"><x-lucide name="save" class="w-4 h-4" /> Enregistrer</x-primary-button>
            </div>
        </form>
    </div>
</x-space-layout>
