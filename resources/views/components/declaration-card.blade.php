{{--
    Carte d'une déclaration dans les listes de l'espace (docs/regles-et-parcours.md, section 12) :
    photo ou pictogramme + badge de statut, titre, catégorie, lieu et date,
    numéro en gras, signaux (correspondances, restitution, objet perdu).
    Toute la carte mène à la page détails de l'objet (actions et historique).
--}}
@props(['declaration'])

@use('App\Enums\DeclarationStatus')
@use('App\Enums\DeclarationType')

@php
    $d = $declaration;
    $place = collect([$d->city, $d->location])->filter()->join(' — ');
    $date = $d->event_date?->isoFormat('D MMMM YYYY');
    $photo = $d->photoUrl();
    $restitution = $d->restitution();
    $matchCount = $d->relationLoaded('matches') ? $d->matches->count() : 0;
    $inRestitution = $restitution && ! $restitution->isCompleted();
    // Seul le propriétaire de la perte confirme avoir récupéré son objet
    $awaitsMe = $inRestitution && $d->type === DeclarationType::Lost;
    $isLostRecord = $d->type === DeclarationType::Mine && $d->status === DeclarationStatus::Lost;
@endphp

<a href="{{ space_route('declarations.show', $d) }}" data-declaration="{{ $d->id }}"
   class="bg-white rounded-2xl shadow-lg overflow-hidden flex flex-col hover:shadow-xl hover:-translate-y-0.5 transition-all focus:outline-none focus:ring-2 focus:ring-brand-400">
    <div class="relative h-40 bg-gray-100 flex items-center justify-center">
        @if ($photo)
            <img src="{{ $photo }}" alt="{{ $d->title }}" class="w-full h-full object-cover" loading="lazy">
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

        {{-- Fiche C'est à moi d'un objet actuellement perdu --}}
        @if ($isLostRecord)
            <p class="mt-3 flex items-center gap-1.5 px-3 py-2 rounded-lg bg-red-50 border border-red-100 text-red-700 text-xs font-medium" data-lost-record>
                <x-lucide name="search-x" class="w-4 h-4 flex-shrink-0" /> Objet perdu : il est recherché dans Objets perdus
            </p>
        @endif

        {{-- Correspondances possibles d'une perte encore recherchée (section 6) --}}
        @if ($matchCount)
            <p class="mt-3 flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-green-50 border border-green-200 text-green-700 text-xs font-semibold" data-matches="{{ $matchCount }}">
                <x-lucide name="sparkles" class="w-4 h-4" />
                {{ $matchCount }} {{ $matchCount > 1 ? 'correspondances possibles' : 'correspondance possible' }}
            </p>
        @endif

        {{-- Restitution en cours : le propriétaire confirme avoir récupéré son objet (section 7) --}}
        @if ($inRestitution)
            <p class="text-xs mt-3 flex items-start gap-1 text-amber-600">
                <x-lucide name="clock" class="w-3.5 h-3.5 mt-px flex-shrink-0" />
                {{ $awaitsMe ? 'Restitution en cours : confirmez dès que vous avez récupéré votre objet' : 'Restitution en cours : le propriétaire confirmera avoir récupéré son objet' }}
            </p>
        @endif
    </div>

    <div class="px-5 py-3 border-t border-gray-100 flex items-center justify-between text-sm text-gray-500">
        <span>Détails et historique</span>
        <x-lucide name="chevron-right" class="w-4 h-4" />
    </div>
</a>
