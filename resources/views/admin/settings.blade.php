{{--
    Réglages du site (docs/regles-et-parcours.md, section 14) : remplacent les valeurs
    par défaut de config/geska.php (App\Support\Settings). Listes : une valeur par ligne.
--}}
@php
    $inputClass = 'block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm';
    $lines = fn (string $field, array $default) => is_array(old($field)) ? implode("\n", old($field)) : old($field, implode("\n", $default));
    $faqItems = array_values(old('faq', $faq));
@endphp

<x-space-layout title="Réglages" active="settings">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-4xl space-y-6"
          @submit.prevent="$store.confirm.submit($el, { title: 'Enregistrer les réglages ?', message: 'Ils s\'appliquent tout de suite à tout le site.', confirmLabel: 'Enregistrer' })">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="rounded-xl bg-red-50 border border-red-100 p-4 text-sm text-red-800" role="alert">
                <p class="font-semibold">Les réglages n'ont pas été enregistrés :</p>
                <ul class="mt-1 list-disc list-inside">
                    @foreach (array_unique($errors->all()) as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8">
            <h2 class="text-lg font-bold text-gray-800 mb-1 flex items-center gap-2"><x-lucide name="map-pin" class="w-5 h-5 text-brand-600" /> Villes</h2>
            <p class="text-gray-500 text-sm mb-4">
                Proposées à l'inscription, dans les déclarations et les filtres. Une ville par ligne.
                Retirer une ville ne modifie pas les comptes et déclarations qui l'utilisent déjà.
            </p>
            <label for="cities" class="sr-only">Villes</label>
            <textarea id="cities" name="cities" rows="8" required class="{{ $inputClass }}">{{ $lines('cities', config('geska.cities')) }}</textarea>
        </section>

        <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8">
            <h2 class="text-lg font-bold text-gray-800 mb-1 flex items-center gap-2"><x-lucide name="tag" class="w-5 h-5 text-brand-600" /> Marques proposées</h2>
            <p class="text-gray-500 text-sm mb-4">Suggestions du formulaire de déclaration (la saisie libre reste possible). Une marque par ligne.</p>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="brands_phone" value="Téléphones" />
                    <textarea id="brands_phone" name="brands_phone" rows="8" required class="{{ $inputClass }}">{{ $lines('brands_phone', config('geska.brands.phone')) }}</textarea>
                </div>
                <div>
                    <x-input-label for="brands_computer" value="Ordinateurs" />
                    <textarea id="brands_computer" name="brands_computer" rows="8" required class="{{ $inputClass }}">{{ $lines('brands_computer', config('geska.brands.computer')) }}</textarea>
                </div>
            </div>
        </section>

        <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8">
            <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2"><x-lucide name="clock" class="w-5 h-5 text-brand-600" /> Délais et contact</h2>
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <x-input-label for="restitution_stale_days" value="Restitution bloquée après (jours)" />
                    <input id="restitution_stale_days" type="number" name="restitution_stale_days" min="1" max="365" required
                           value="{{ old('restitution_stale_days', config('geska.restitution_stale_days')) }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <x-input-label for="trash_days" value="Corbeille conservée (jours)" />
                    <input id="trash_days" type="number" name="trash_days" min="1" max="365" required
                           value="{{ old('trash_days', config('geska.trash_days')) }}" class="{{ $inputClass }}">
                </div>
                <div>
                    <x-input-label for="contact_email" value="Email de contact public" />
                    <input id="contact_email" type="email" name="contact_email" maxlength="190" required
                           value="{{ old('contact_email', config('geska.contact.email')) }}" class="{{ $inputClass }}">
                </div>
            </div>
        </section>

        <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8" x-data="{ items: @js($faqItems) }">
            <h2 class="text-lg font-bold text-gray-800 mb-1 flex items-center gap-2"><x-lucide name="circle-help" class="w-5 h-5 text-brand-600" /> Questions fréquentes</h2>
            <p class="text-gray-500 text-sm mb-4">Affichées sur la page FAQ et dans « Aide et support », dans cet ordre.</p>

            <div class="space-y-4">
                <template x-for="(item, index) in items" :key="index">
                    <div class="rounded-xl border border-gray-200 p-4">
                        <div class="flex items-center justify-between gap-3 mb-2">
                            <span class="text-xs font-semibold text-gray-400 uppercase tracking-wide" x-text="'Question ' + (index + 1)"></span>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="items.splice(index - 1, 0, items.splice(index, 1)[0])" :disabled="index === 0"
                                        class="p-1.5 rounded-lg text-gray-500 hover:bg-gray-100 disabled:opacity-30" aria-label="Monter"><x-lucide name="arrow-up" class="w-4 h-4" /></button>
                                <button type="button" @click="items.splice(index + 1, 0, items.splice(index, 1)[0])" :disabled="index === items.length - 1"
                                        class="p-1.5 rounded-lg text-gray-500 hover:bg-gray-100 disabled:opacity-30" aria-label="Descendre"><x-lucide name="arrow-down" class="w-4 h-4" /></button>
                                <button type="button" @click="items.splice(index, 1)" :disabled="items.length === 1"
                                        class="p-1.5 rounded-lg text-gray-500 hover:bg-red-50 hover:text-red-600 disabled:opacity-30" aria-label="Supprimer la question"><x-lucide name="trash-2" class="w-4 h-4" /></button>
                            </div>
                        </div>
                        <input type="text" :name="'faq[' + index + '][q]'" x-model="item.q" required maxlength="200" placeholder="Question"
                               class="block w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm font-medium" aria-label="Question">
                        <textarea :name="'faq[' + index + '][a]'" x-model="item.a" required maxlength="2000" rows="3" placeholder="Réponse"
                                  class="block mt-2 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm" aria-label="Réponse"></textarea>
                    </div>
                </template>
            </div>

            <button type="button" @click="items.push({ q: '', a: '' })" class="mt-4 px-4 py-2 rounded-xl border border-gray-200 text-gray-600 text-sm font-medium hover:bg-gray-50 inline-flex items-center gap-1.5">
                <x-lucide name="plus" class="w-4 h-4" /> Ajouter une question
            </button>
        </section>

        <x-primary-button><x-lucide name="save" class="w-4 h-4" /> Enregistrer les réglages</x-primary-button>
    </form>
</x-space-layout>
