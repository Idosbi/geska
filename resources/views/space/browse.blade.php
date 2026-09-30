{{--
    « Tous mes signalements » de l'autorité (docs/regles-et-parcours.md, section 15) : les objets
    déclarés par son service (perdus / volés et saisis / trouvés, tous statuts) en un seul tableau
    filtrable, 25 lignes par page ; chaque ligne mène à sa page détails.
--}}
@use('App\Enums\DeclarationType')

@php $viewer = auth()->user(); @endphp

<x-space-layout title="Tous mes signalements" active="browse">
    <p class="text-gray-500 mb-6">
        Tous les objets signalés par votre service, perdus / volés et saisis / trouvés, en une seule liste.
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
            <p>{{ array_filter($filters) ? 'Aucun objet ne correspond à votre recherche.' : "Votre service n'a encore rien signalé." }}</p>
        </div>
    @else
        <x-declarations-table :declarations="$declarations" />
    @endif

    <x-pagination :paginator="$declarations" />
</x-space-layout>
