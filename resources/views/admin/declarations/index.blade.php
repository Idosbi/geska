{{-- Admin : toutes les déclarations, en tableau filtrable (docs/regles-et-parcours.md, section 14) --}}
@use('App\Enums\Category')
@use('App\Enums\DeclarationStatus')
@use('App\Enums\DeclarationType')
@use('App\Support\BrowseFilters')

@php
    $select = 'block w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm';
    $statuses = collect(DeclarationStatus::cases())->mapWithKeys(fn (DeclarationStatus $s) => [$s->value => match ($s) {
        DeclarationStatus::Searching => 'Recherché',
        DeclarationStatus::Found => 'Trouvé / retrouvé',
        DeclarationStatus::InProgress => 'Restitution en cours',
        DeclarationStatus::Returned => 'Restitué',
        DeclarationStatus::Owned => 'À moi',
        DeclarationStatus::Lost => 'Perdu (fiche)',
    }]);
@endphp

<x-space-layout title="Déclarations" active="declarations">
    <form method="GET" action="{{ route('admin.declarations') }}" class="bg-white rounded-2xl shadow-lg p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
        <div class="relative lg:col-span-2">
            <label for="q" class="sr-only">Rechercher</label>
            <x-lucide name="search" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Objet, lieu, numéro..." class="{{ $select }} pl-9">
        </div>
        <div class="relative lg:col-span-2">
            <label for="declarant" class="sr-only">Déclarant</label>
            <x-lucide name="user" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
            <input id="declarant" type="search" name="declarant" value="{{ $filters['declarant'] ?? '' }}" maxlength="100" placeholder="Déclarant : nom, email, téléphone, service..." class="{{ $select }} pl-9">
        </div>
        <select name="type" class="{{ $select }}" onchange="this.form.submit()" aria-label="Type">
            <option value="">Tous les types</option>
            @foreach (DeclarationType::cases() as $type)
                <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        <select name="status" class="{{ $select }}" onchange="this.form.submit()" aria-label="Statut">
            <option value="">Tous les statuts</option>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="category" class="{{ $select }}" onchange="this.form.submit()" aria-label="Catégorie">
            <option value="">Toutes les catégories</option>
            @foreach (Category::cases() as $category)
                <option value="{{ $category->value }}" @selected(($filters['category'] ?? null) === $category->value)>{{ $category->label() }}</option>
            @endforeach
        </select>
        <div class="grid grid-cols-2 gap-3">
            <select name="city" class="{{ $select }}" onchange="this.form.submit()" aria-label="Ville">
                <option value="">Villes</option>
                @foreach (config('geska.cities') as $city)
                    <option value="{{ $city }}" @selected(($filters['city'] ?? null) === $city)>{{ $city }}</option>
                @endforeach
            </select>
            <select name="tri" class="{{ $select }}" onchange="this.form.submit()" aria-label="Tri">
                @foreach (BrowseFilters::SORTS as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['tri'] ?? 'recent') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="sr-only">Filtrer</button>
    </form>

    <div class="flex items-center justify-between mb-3 text-sm text-gray-500">
        <p data-total="{{ $declarations->total() }}">{{ number_format($declarations->total(), 0, ',', ' ') }} {{ $declarations->total() > 1 ? 'déclarations' : 'déclaration' }}</p>
        <div class="flex items-center gap-4">
            @if (array_filter($filters))
                <a href="{{ route('admin.declarations') }}" class="text-brand-600 hover:underline inline-flex items-center gap-1"><x-lucide name="x" class="w-4 h-4" /> Effacer les filtres</a>
            @endif
            @unless ($declarations->isEmpty())
                {{-- Export des déclarations affichées par les filtres (inscrit au journal) --}}
                <a href="{{ route('admin.declarations.export', array_filter($filters)) }}" data-export class="px-3 py-1.5 rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 inline-flex items-center gap-1.5">
                    <x-lucide name="download" class="w-4 h-4" /> Exporter (CSV)
                </a>
            @endunless
        </div>
    </div>

    @if ($declarations->isEmpty())
        <div class="text-center py-16 text-gray-400">
            <x-lucide name="files" class="w-16 h-16 mx-auto mb-4 opacity-50" />
            <p>Aucune déclaration ne correspond.</p>
        </div>
    @else
        <x-declarations-table :declarations="$declarations" admin />
    @endif

    <x-pagination :paginator="$declarations" />
</x-space-layout>
