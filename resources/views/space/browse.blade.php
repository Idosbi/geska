{{--
    « Parcourir » intégré à l'espace autorité (docs/regles-et-parcours.md, sections 9 et 15) :
    mêmes objets et filtres que la page publique, avec le numéro et les coordonnées du
    déclarant. Ses propres signalements mènent à leur page détails.
--}}
@use('App\Enums\DeclarationType')

@php $viewer = auth()->user(); @endphp

<x-space-layout title="Parcourir" active="browse">
    <p class="text-gray-500 mb-6">
        Objets perdus et trouvés déclarés sur GesKa, avec leur numéro et les coordonnées du déclarant.
        Recherchez aussi par IMEI, adresse MAC ou numéro de pièce.
    </p>

    <x-browse-filters :action="space_route('browse')" :filters="$filters" identifiers class="mb-6" />

    <div class="flex items-center justify-between mb-4 text-sm text-gray-500">
        <p data-total="{{ $declarations->total() }}">{{ $declarations->total() }} {{ $declarations->total() > 1 ? 'objets' : 'objet' }}</p>
        @if (array_filter($filters))
            <a href="{{ space_route('browse') }}" class="text-brand-600 hover:underline inline-flex items-center gap-1">
                <x-lucide name="x" class="w-4 h-4" /> Effacer les filtres
            </a>
        @endif
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
        @forelse ($declarations as $d)
            @php
                $photo = $d->photoUrl();
                $isOwn = $d->user_id === $viewer->id;
            @endphp
            <article class="bg-white rounded-2xl shadow-lg overflow-hidden flex flex-col" data-browse="{{ $d->id }}">
                <div class="relative h-40 bg-gray-100 flex items-center justify-center">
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

                <div class="p-5 flex-1 space-y-3">
                    <div>
                        <h2 class="font-semibold text-gray-800 truncate">{{ $d->title }}</h2>
                        <p class="text-xs text-gray-400 mt-0.5 flex items-center gap-1">
                            <x-lucide :name="$d->category->icon()" class="w-3.5 h-3.5" /> {{ $d->categoryLabel() }}
                        </p>
                        @if ($d->identifier)
                            <p class="text-xs text-gray-500 mt-1.5 truncate">
                                {{ $d->identifierLabel() }} : <span class="font-mono font-semibold text-gray-800">{{ $d->identifier }}</span>
                            </p>
                        @endif
                        <p class="text-sm text-gray-500 mt-2 flex items-center gap-1.5">
                            <x-lucide name="map-pin" class="w-3.5 h-3.5 flex-shrink-0" />
                            <span class="truncate">{{ collect([$d->city, $d->location])->filter()->join(' — ') }}{{ $d->event_date ? ' • '.$d->event_date->isoFormat('D MMM YYYY') : '' }}</span>
                        </p>
                    </div>

                    @if ($isOwn)
                        <a href="{{ space_route('declarations.show', $d) }}" class="block text-center py-2.5 rounded-xl border border-gray-200 text-sm font-medium text-gray-600 hover:bg-gray-50">
                            Votre signalement — voir les détails
                        </a>
                    @else
                        <x-declarant-contact :declaration="$d" />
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

    <x-pagination :paginator="$declarations" />
</x-space-layout>
