{{--
    « Parcourir » intégré à l'espace autorité (docs/regles-et-parcours.md, sections 9 et 15) :
    mêmes objets et filtres que la page publique, en tableau (25 lignes par page), avec le
    numéro et les coordonnées du déclarant. Ses propres signalements mènent à leur page détails.
--}}
@use('App\Enums\DeclarationType')

@php $viewer = auth()->user(); @endphp

<x-space-layout title="Parcourir" active="browse">
    <p class="text-gray-500 mb-6">
        Objets perdus et trouvés déclarés sur GesKa, avec leur numéro et les coordonnées du déclarant.
        Recherchez aussi par IMEI, adresse MAC ou numéro de pièce.
    </p>

    <x-browse-filters :action="space_route('browse')" :filters="$filters" identifiers sortable class="mb-6" />

    <div class="flex items-center justify-between mb-4 text-sm text-gray-500">
        <p data-total="{{ $declarations->total() }}">{{ $declarations->total() }} {{ $declarations->total() > 1 ? 'objets' : 'objet' }}</p>
        @if (array_filter($filters))
            <a href="{{ space_route('browse') }}" class="text-brand-600 hover:underline inline-flex items-center gap-1">
                <x-lucide name="x" class="w-4 h-4" /> Effacer les filtres
            </a>
        @endif
    </div>

    @if ($declarations->isEmpty())
        <div class="text-center py-16 text-gray-400">
            <x-lucide name="package-search" class="w-16 h-16 mx-auto mb-4 opacity-50" />
            <p>Aucun objet ne correspond à votre recherche.</p>
        </div>
    @else
        <x-declarations-table :declarations="$declarations" with-declarant />
    @endif

    <x-pagination :paginator="$declarations" />
</x-space-layout>
