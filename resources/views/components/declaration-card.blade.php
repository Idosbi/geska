{{--
    Carte d'une déclaration dans les listes de l'espace (docs/regles-et-parcours.md, section 12) :
    photo ou pictogramme + badge de statut, titre, catégorie, lieu et date,
    numéro en gras ; pied : Détails + actions permises par la DeclarationPolicy.
    La fenêtre "Détails" montre la photo en entier (agrandissable).
--}}
@props(['declaration'])

@php
    $d = $declaration;
    $place = collect([$d->city, $d->location])->filter()->join(' — ');
    $date = $d->event_date?->isoFormat('D MMMM YYYY');
    $photo = $d->photoUrl();
@endphp

<article x-data="{ details: false }" class="bg-white rounded-2xl shadow-lg overflow-hidden flex flex-col" data-declaration="{{ $d->id }}">
    <div class="relative h-40 bg-gray-100 flex items-center justify-center">
        @if ($photo)
            <img src="{{ $photo }}" alt="{{ $d->title }}" class="w-full h-full object-cover">
        @else
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center {{ $d->type->iconClasses() }}">
                <x-lucide :name="$d->category->icon()" class="w-8 h-8" />
            </div>
        @endif
        <span class="absolute top-3 left-3 px-3 py-1 rounded-full text-xs font-medium shadow-sm {{ $d->status->badgeClasses() }}">
            {{ $d->statusLabel() }}
        </span>
        @if ($d->is_official)
            <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-700 inline-flex items-center gap-1">
                <x-lucide name="shield-check" class="w-3.5 h-3.5" /> Officiel
            </span>
        @endif
    </div>

    <div class="p-5 flex-1">
        <h3 class="font-semibold text-gray-800 truncate">{{ $d->title }}</h3>
        <p class="text-xs text-gray-400 mt-0.5 flex items-center gap-1">
            <x-lucide :name="$d->category->icon()" class="w-3.5 h-3.5" /> {{ $d->categoryLabel() }}
        </p>
        @if ($place || $date)
            <p class="text-sm text-gray-500 mt-2 flex items-center gap-1.5">
                <x-lucide name="map-pin" class="w-3.5 h-3.5 flex-shrink-0" />
                <span class="truncate">{{ collect([$place, $date])->filter()->join(' • ') }}</span>
            </p>
        @endif
        @if ($d->identifier)
            <p class="text-xs text-gray-500 mt-1.5 truncate">
                {{ $d->identifierLabel() }} : <span class="font-mono font-semibold text-gray-700">{{ $d->identifier }}</span>
            </p>
        @endif
        @if ($d->type === \App\Enums\DeclarationType::Mine && $d->status === \App\Enums\DeclarationStatus::Lost)
            <a href="{{ route('citizen.lost') }}" class="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-red-600 hover:underline">
                <x-lucide name="search" class="w-3.5 h-3.5" /> Voir la déclaration de perte
            </a>
        @endif
    </div>

    <div class="px-5 py-3 border-t border-gray-100 flex items-center gap-2">
        <button type="button" @click="details = true" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100 transition-colors">
            <x-lucide name="eye" class="w-4 h-4" /> Détails
        </button>

        <div class="ml-auto flex items-center gap-1">
            {{-- Fiche C'est à moi active : déclarer l'objet perdu, formulaire pré-rempli --}}
            @if ($d->type === \App\Enums\DeclarationType::Mine && $d->status === \App\Enums\DeclarationStatus::Owned)
                <a href="{{ route('citizen.declare', ['type' => 'lost', 'from_mine' => $d->id, 'from' => 'mine']) }}"
                   class="p-2 rounded-lg text-gray-400 hover:bg-red-100 hover:text-red-600 transition-colors" title="Je l'ai perdu">
                    <x-lucide name="search-x" class="w-5 h-5" />
                </a>
            @endif
            @can('delete', $d)
                <form method="POST" action="{{ route('citizen.declarations.destroy', $d) }}" x-data
                      @submit.prevent="$store.confirm.submit($el, {
                          title: 'Supprimer cette déclaration ?',
                          message: 'Elle sera retirée définitivement de GesKa et ne pourra pas être récupérée.',
                          subject: @js($d->confirmSubject()),
                          confirmLabel: 'Supprimer',
                          danger: true,
                      })">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="p-2 rounded-lg text-gray-400 hover:bg-red-100 hover:text-red-600 transition-colors" title="Supprimer">
                        <x-lucide name="trash-2" class="w-5 h-5" />
                    </button>
                </form>
            @endcan
        </div>
    </div>

    {{-- Fenêtre "Détails de l'objet" --}}
    <template x-teleport="body">
        <div x-show="details" x-transition.opacity style="display: none" @keydown.escape.window="details = false"
             class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-gray-900/60" @click.self="details = false"
             role="dialog" aria-modal="true">
            <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-100 flex items-center justify-between gap-4">
                    <h3 class="text-lg font-bold text-gray-800">Détails de l'objet</h3>
                    <button type="button" @click="details = false" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600" aria-label="Fermer">
                        <x-lucide name="x" class="w-5 h-5" />
                    </button>
                </div>
                <div class="p-6">
                    @if ($photo)
                        {{-- Photo entière (jamais recadrée) en petit format ; "Agrandir" = plein écran --}}
                        <button type="button" @click="$store.viewer.show(@js($photo))" title="Agrandir la photo"
                                class="relative block w-full mb-5 rounded-xl border border-gray-100 bg-gray-50 overflow-hidden group cursor-zoom-in">
                            <img src="{{ $photo }}" alt="{{ $d->title }}" class="w-full h-40 object-contain mx-auto">
                            <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 text-xs font-medium text-white bg-gray-900/60 px-2 py-1 rounded-lg opacity-80 group-hover:opacity-100">
                                <x-lucide name="maximize-2" class="w-3.5 h-3.5" /> Agrandir
                            </span>
                        </button>
                    @endif

                    <h4 class="text-lg font-bold text-gray-800 mb-3">{{ $d->title }}</h4>
                    <dl class="divide-y divide-gray-100 mb-4 text-sm">
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-gray-500">Catégorie</dt>
                            <dd class="font-medium text-gray-800 text-right">{{ $d->categoryLabel() }}</dd>
                        </div>
                        @if ($d->identifier)
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-gray-500">{{ $d->identifierLabel() }}</dt>
                                <dd class="font-mono font-semibold text-gray-800 text-right">{{ $d->identifier }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-gray-500">Statut</dt>
                            <dd class="font-medium text-gray-800 text-right">{{ $d->statusLabel() }}</dd>
                        </div>
                        @if ($date)
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-gray-500">Date</dt>
                                <dd class="font-medium text-gray-800 text-right">{{ $date }}</dd>
                            </div>
                        @endif
                        @if ($place)
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-gray-500">Lieu</dt>
                                <dd class="font-medium text-gray-800 text-right">{{ $place }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-gray-500">Déclaré le</dt>
                            <dd class="font-medium text-gray-800 text-right">{{ $d->created_at->isoFormat('D MMMM YYYY') }}</dd>
                        </div>
                    </dl>
                    @if ($d->description)
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1.5">
                            {{ $d->type === \App\Enums\DeclarationType::Mine ? 'Preuve de possession' : 'Description' }}
                        </p>
                        <p class="text-sm text-gray-600 whitespace-pre-line">{{ $d->description }}</p>
                    @endif
                </div>
            </div>
        </div>
    </template>
</article>
