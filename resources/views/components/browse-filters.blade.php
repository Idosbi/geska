{{--
    Filtres de « Parcourir » (App\Support\BrowseFilters) : recherche, type,
    catégorie, ville. Envoi en GET : l'adresse de la page reste partageable.

    <x-browse-filters :action="route('browse')" :filters="$filters" />
    - identifiers : la recherche porte aussi sur le numéro (autorité)
--}}
@props(['action', 'filters', 'identifiers' => false])

@use('App\Enums\Category')
@use('App\Enums\DeclarationType')

@php
    $selectClass = 'block w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm';
    $typeLabels = auth()->user()?->isAuthority()
        ? ['lost' => 'Perdus / volés', 'found' => 'Saisis / trouvés']
        : ['lost' => 'Objets perdus', 'found' => 'Objets trouvés'];
@endphp

<form method="GET" action="{{ $action }}" {{ $attributes->class(['bg-white rounded-2xl shadow-lg p-4 grid grid-cols-1 md:grid-cols-5 gap-3']) }}>
    <div class="md:col-span-2 relative">
        <label for="q" class="sr-only">Rechercher</label>
        <x-lucide name="search" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
        <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"
               placeholder="{{ $identifiers ? 'Rechercher : numéro, iPhone, marché...' : 'Rechercher : iPhone, Dell, marché...' }}"
               class="{{ $selectClass }} pl-9">
    </div>
    <div>
        <label for="type" class="sr-only">Type</label>
        <select id="type" name="type" class="{{ $selectClass }}" onchange="this.form.submit()">
            <option value="">Perdus et trouvés</option>
            @foreach ([DeclarationType::Lost, DeclarationType::Found] as $type)
                <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $typeLabels[$type->value] }}</option>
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
