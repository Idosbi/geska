{{--
    Parcourir les objets perdus et trouvés (docs/regles-et-parcours.md, sections 9 et 13) :
    filtres type / catégorie / ville / recherche, 15 par page, bouton « Contacter ».
    Ni numéro, ni nom du déclarant. Une seule fenêtre de contact pour toute la page.
--}}
@use('App\Enums\Category')
@use('App\Enums\DeclarationType')

@php
    $user = auth()->user();
    $selectClass = 'block w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm';
    $contactErrors = $errors->getBag('contact');

    // Envoi refusé : la fenêtre se rouvre sur le même objet
    $reopen = $contactErrors->any() && old('declaration_id')
        ? ['id' => (int) old('declaration_id'), 'title' => (string) old('declaration_title')]
        : null;
@endphp

<x-public-layout title="Parcourir les objets" active="browse">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12"
         x-data="{
             contact: @js($reopen ?? ['id' => null, 'title' => '']),
             open: @js((bool) $reopen),
             action: @js(route('browse.contact', '__ID__')),
             show(id, title) { this.contact = { id, title }; this.open = true },
         }">
        <div class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800 mb-2">Parcourir les objets</h1>
            <p class="text-gray-600">Objets perdus et trouvés déclarés au Burkina Faso. Vous reconnaissez un objet ? Contactez la personne qui l'a déclaré.</p>
        </div>

        {{-- Filtres (GET : l'adresse de la page reste partageable) --}}
        <form method="GET" action="{{ route('browse') }}" class="bg-white rounded-2xl shadow-lg p-4 mb-8 grid grid-cols-1 md:grid-cols-5 gap-3">
            <div class="md:col-span-2 relative">
                <label for="q" class="sr-only">Rechercher</label>
                <x-lucide name="search" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Rechercher : iPhone, Dell, marché..."
                       class="{{ $selectClass }} pl-9">
            </div>
            <div>
                <label for="type" class="sr-only">Type</label>
                <select id="type" name="type" class="{{ $selectClass }}" onchange="this.form.submit()">
                    <option value="">Perdus et trouvés</option>
                    @foreach ([DeclarationType::Lost, DeclarationType::Found] as $type)
                        <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $type->label() }}s</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="category" class="sr-only">Catégorie</label>
                <select id="category" name="category" class="{{ $selectClass }}" onchange="this.form.submit()">
                    <option value="">Toutes les catégories</option>
                    @foreach (Category::cases() as $category)
                        <option value="{{ $category->value }}" @selected(($filters['category'] ?? null) === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="city" class="sr-only">Ville</label>
                <select id="city" name="city" class="{{ $selectClass }}" onchange="this.form.submit()">
                    <option value="">Toutes les villes</option>
                    @foreach (config('geska.cities') as $city)
                        <option value="{{ $city }}" @selected(($filters['city'] ?? null) === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button type="submit" class="px-4 py-2 rounded-xl bg-gray-800 text-white text-sm">Filtrer</button></noscript>
        </form>

        <div class="flex items-center justify-between mb-4 text-sm text-gray-500">
            <p data-total="{{ $declarations->total() }}">
                {{ $declarations->total() }} {{ $declarations->total() > 1 ? 'objets' : 'objet' }}
            </p>
            @if (array_filter($filters))
                <a href="{{ route('browse') }}" class="text-brand-600 hover:underline inline-flex items-center gap-1">
                    <x-lucide name="x" class="w-4 h-4" /> Effacer les filtres
                </a>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($declarations as $d)
                @php
                    $photo = $d->photoUrl();
                    $isOwn = $user && $d->user_id === $user->id;
                @endphp
                <article class="bg-white rounded-2xl shadow-lg overflow-hidden flex flex-col" data-browse="{{ $d->id }}">
                    <div class="relative h-44 bg-gray-100 flex items-center justify-center">
                        @if ($photo)
                            <button type="button" class="w-full h-full cursor-zoom-in" @click="$store.viewer.show(@js($photo))" title="Agrandir la photo">
                                <img src="{{ $photo }}" alt="{{ $d->title }}" class="w-full h-full object-cover" loading="lazy">
                            </button>
                        @else
                            <div class="w-16 h-16 rounded-2xl flex items-center justify-center {{ $d->type->iconClasses() }}">
                                <x-lucide :name="$d->category->icon()" class="w-8 h-8" />
                            </div>
                        @endif
                        <span @class(['absolute top-3 left-3 px-3 py-1 rounded-full text-xs font-medium shadow-sm',
                                      'bg-red-100 text-red-700' => $d->type === DeclarationType::Lost,
                                      'bg-green-100 text-green-700' => $d->type === DeclarationType::Found])>
                            {{ $d->type === DeclarationType::Lost ? 'Perdu' : 'Trouvé' }}
                        </span>
                        @if ($d->is_official)
                            <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-700 inline-flex items-center gap-1">
                                <x-lucide name="shield-check" class="w-3.5 h-3.5" /> Officiel
                            </span>
                        @endif
                    </div>

                    <div class="p-5 flex-1">
                        <h2 class="font-semibold text-gray-800 truncate">{{ $d->title }}</h2>
                        <p class="text-xs text-gray-400 mt-0.5 flex items-center gap-1">
                            <x-lucide :name="$d->category->icon()" class="w-3.5 h-3.5" /> {{ $d->categoryLabel() }}
                        </p>
                        <p class="text-sm text-gray-500 mt-2 flex items-center gap-1.5">
                            <x-lucide name="map-pin" class="w-3.5 h-3.5 flex-shrink-0" />
                            <span class="truncate">{{ collect([$d->city, $d->location])->filter()->join(' — ') }}</span>
                        </p>
                        @if ($d->event_date)
                            <p class="text-sm text-gray-500 mt-1 flex items-center gap-1.5">
                                <x-lucide name="calendar" class="w-3.5 h-3.5 flex-shrink-0" />
                                {{ $d->type === DeclarationType::Lost ? 'Perdu le' : 'Trouvé le' }} {{ $d->event_date->isoFormat('D MMMM YYYY') }}
                            </p>
                        @endif
                        @if ($d->description)
                            <p class="text-sm text-gray-600 mt-3 line-clamp-2">{{ $d->description }}</p>
                        @endif
                    </div>

                    <div class="px-5 pb-5">
                        @if ($isOwn)
                            <p class="text-center text-xs text-gray-400 py-2.5">Votre déclaration</p>
                        @else
                            <button type="button" @click="show({{ $d->id }}, @js($d->title))"
                                    class="w-full py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 hover:shadow-lg hover:shadow-brand-500/30 transition">
                                <x-lucide name="message-circle" class="w-4 h-4" /> Contacter
                            </button>
                        @endif
                    </div>
                </article>
            @empty
                <div class="col-span-full text-center py-16 text-gray-400">
                    <x-lucide name="package-search" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                    <p>Aucun objet ne correspond à votre recherche.</p>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($declarations->hasPages())
            <nav class="flex items-center justify-between mt-8" aria-label="Pagination">
                <p class="text-sm text-gray-500">Page {{ $declarations->currentPage() }} sur {{ $declarations->lastPage() }}</p>
                <div class="flex items-center gap-2">
                    @if ($declarations->onFirstPage())
                        <span class="px-4 py-2 rounded-xl border border-gray-200 text-gray-300 text-sm inline-flex items-center gap-1"><x-lucide name="chevron-left" class="w-4 h-4" /> Précédent</span>
                    @else
                        <a href="{{ $declarations->previousPageUrl() }}" rel="prev" class="px-4 py-2 rounded-xl border border-gray-200 text-gray-700 text-sm hover:bg-gray-50 inline-flex items-center gap-1"><x-lucide name="chevron-left" class="w-4 h-4" /> Précédent</a>
                    @endif
                    @if ($declarations->hasMorePages())
                        <a href="{{ $declarations->nextPageUrl() }}" rel="next" class="px-4 py-2 rounded-xl border border-gray-200 text-gray-700 text-sm hover:bg-gray-50 inline-flex items-center gap-1">Suivant <x-lucide name="chevron-right" class="w-4 h-4" /></a>
                    @else
                        <span class="px-4 py-2 rounded-xl border border-gray-200 text-gray-300 text-sm inline-flex items-center gap-1">Suivant <x-lucide name="chevron-right" class="w-4 h-4" /></span>
                    @endif
                </div>
            </nav>
        @endif

        {{-- ===================== Fenêtre « Contacter » (une seule pour la page) ===================== --}}
        <div x-show="open" x-transition.opacity style="display: none" @keydown.escape.window="open = false"
             class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="open = false" role="dialog" aria-modal="true">
            <form method="POST" :action="action.replace('__ID__', contact.id)"
                  class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto">
                @csrf
                <input type="hidden" name="declaration_id" :value="contact.id">
                <input type="hidden" name="declaration_title" :value="contact.title">
                <div class="p-6 border-b border-gray-100 flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-800">Contacter le déclarant</h2>
                        <p class="text-sm text-gray-500 mt-0.5">Au sujet de « <span x-text="contact.title"></span> »</p>
                    </div>
                    <button type="button" @click="open = false" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100" aria-label="Fermer">
                        <x-lucide name="x" class="w-5 h-5" />
                    </button>
                </div>
                <div class="p-6 space-y-4">
                    @guest
                        <div>
                            <x-input-label for="sender_name" value="Votre nom *" />
                            <x-text-input id="sender_name" name="sender_name" class="block mt-1 w-full" :value="old('sender_name')" required maxlength="150" />
                            <x-input-error :messages="$contactErrors->get('sender_name')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="sender_email" value="Votre email *" />
                            <x-text-input id="sender_email" type="email" name="sender_email" class="block mt-1 w-full" :value="old('sender_email')" required maxlength="190" />
                            <x-input-error :messages="$contactErrors->get('sender_email')" class="mt-2" />
                        </div>
                    @else
                        <p class="text-sm text-gray-500">La réponse arrivera à <strong>{{ $user->email }}</strong>.</p>
                    @endguest
                    <div>
                        <x-input-label for="message" value="Votre message *" />
                        <textarea id="message" name="message" rows="5" minlength="10" maxlength="2000" required
                                  class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 resize-none text-sm"
                                  placeholder="Décrivez ce qui prouve que c'est votre objet (couleur, coque, contenu...) ou où vous l'avez vu.">{{ old('message') }}</textarea>
                        <x-input-error :messages="$contactErrors->get('message')" class="mt-2" />
                    </div>
                    <p class="text-xs text-gray-500 bg-gray-50 rounded-xl p-3 flex items-start gap-2">
                        <x-lucide name="shield" class="w-4 h-4 flex-shrink-0 text-gray-400" />
                        <span>Votre message est transmis par GesKa. Vous ne verrez pas les coordonnées du déclarant : il vous répondra par email.</span>
                    </p>
                </div>
                <div class="px-6 pb-6 flex gap-3">
                    <button type="button" @click="open = false" class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">Annuler</button>
                    <button type="submit" class="flex-1 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold inline-flex items-center justify-center gap-2">
                        <x-lucide name="send" class="w-4 h-4" /> Envoyer
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-public-layout>
