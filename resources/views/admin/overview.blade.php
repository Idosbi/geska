{{--
    Vue d'ensemble de l'admin (docs/regles-et-parcours.md, section 14) : ce qui attend
    une action, puis les statistiques (App\Support\AdminStats) — chiffres clés, 30
    derniers jours, répartition par ville et par catégorie.
--}}
@php
    $cards = [
        ['key' => 'restitutions', 'label' => 'Restitutions bloquées', 'hint' => 'sans confirmation depuis '.config('geska.restitution_stale_days').' jours', 'icon' => 'handshake', 'route' => 'admin.restitutions', 'box' => 'bg-orange-100', 'color' => 'text-orange-600'],
        ['key' => 'deletions', 'label' => 'Demandes de suppression', 'hint' => 'en attente de validation', 'icon' => 'user-x', 'route' => 'admin.deletions', 'box' => 'bg-red-100', 'color' => 'text-red-600'],
        ['key' => 'reports', 'label' => 'Messages signalés', 'hint' => 'signalés comme abusifs', 'icon' => 'flag', 'route' => 'admin.reports', 'box' => 'bg-rose-100', 'color' => 'text-rose-600'],
        ['key' => 'duplicates', 'label' => 'Numéros en double', 'hint' => 'enregistrés par plusieurs comptes', 'icon' => 'copy', 'route' => 'admin.duplicates', 'box' => 'bg-purple-100', 'color' => 'text-purple-600'],
        ['key' => 'messages', 'label' => "Messages à l'équipe", 'hint' => 'non lus', 'icon' => 'inbox', 'route' => 'admin.messages', 'box' => 'bg-blue-100', 'color' => 'text-blue-600'],
        ['key' => 'testimonials', 'label' => 'Avis publiés', 'hint' => $hiddenTestimonials.' masqué'.($hiddenTestimonials > 1 ? 's' : ''), 'icon' => 'star', 'route' => 'admin.testimonials', 'box' => 'bg-amber-100', 'color' => 'text-amber-600'],
        ['key' => 'authorities', 'label' => 'Comptes autorité', 'hint' => 'police, gendarmerie', 'icon' => 'shield-check', 'route' => 'admin.authorities', 'box' => 'bg-indigo-100', 'color' => 'text-indigo-600'],
    ];
    $n = fn (int $value) => number_format($value, 0, ',', ' ');
    $tiles = [
        ['key' => 'lost', 'label' => 'Pertes déclarées', 'value' => $n($totals['lost']), 'detail' => $n($totals['lost_searching']).' encore recherchées'],
        ['key' => 'found', 'label' => 'Objets trouvés déclarés', 'value' => $n($totals['found']), 'detail' => $n($totals['found_available']).' encore disponibles'],
        ['key' => 'restitutions', 'label' => 'Restitutions terminées', 'value' => $n($totals['restitutions']), 'detail' => $n($totals['restitutions_pending']).' en cours'],
        ['key' => 'resolution', 'label' => 'Pertes résolues', 'value' => $totals['resolution_rate'] === null ? '—' : $totals['resolution_rate'].' %', 'detail' => 'retrouvées ou restituées'],
        ['key' => 'mine', 'label' => "Fiches C'est à moi", 'value' => $n($totals['mine']), 'detail' => 'objets enregistrés'],
        ['key' => 'citizens', 'label' => 'Citoyens inscrits', 'value' => $n($totals['citizens']), 'detail' => '+'.$n($totals['citizens_recent']).' en 30 jours'],
    ];
@endphp

<x-space-layout title="Vue d'ensemble" active="overview">
    {{-- ===================== À traiter ===================== --}}
    <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-3">À traiter</h2>
    {{-- Icône et compteur sur une ligne, libellé dessous : le texte garde toute la largeur de la carte --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-4 mb-10">
        @foreach ($cards as $card)
            <a href="{{ route($card['route']) }}" class="bg-white rounded-2xl shadow-lg p-5 hover:shadow-xl transition-shadow">
                <div class="flex items-center justify-between gap-3">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0 {{ $card['box'] }}">
                        <x-lucide :name="$card['icon']" :class="'w-6 h-6 '.$card['color']" />
                    </div>
                    <div class="text-3xl font-bold text-gray-800" data-count="{{ $card['key'] }}">{{ $counts[$card['key']] }}</div>
                </div>
                <div class="text-gray-700 font-medium mt-4">{{ $card['label'] }}</div>
                <div class="text-xs text-gray-400 mt-0.5">{{ $card['hint'] }}</div>
            </a>
        @endforeach
    </div>

    {{-- ===================== Chiffres clés ===================== --}}
    <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-3">Chiffres clés</h2>
    <div class="grid grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6 gap-4 mb-10">
        @foreach ($tiles as $tile)
            <div class="bg-white rounded-2xl shadow-lg p-5">
                <p class="text-sm text-gray-500">{{ $tile['label'] }}</p>
                <p class="text-2xl font-semibold text-gray-900 mt-1" data-stat="{{ $tile['key'] }}">{{ $tile['value'] }}</p>
                <p class="text-xs text-gray-400 mt-1">{{ $tile['detail'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- ===================== 30 derniers jours (une série par graphique : échelles différentes) ===================== --}}
    <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-3">{{ \App\Support\AdminStats::DAYS }} derniers jours</h2>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-10">
        @foreach ($daily as $series)
            <x-admin.column-chart :title="$series['title']" :points="$series['points']" />
        @endforeach
    </div>

    {{-- ===================== Répartition ===================== --}}
    <h2 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-3">Déclarations perdues et trouvées</h2>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-admin.bar-list title="Par ville" :rows="$byCity" />
        <x-admin.bar-list title="Par catégorie" :rows="$byCategory" />
    </div>
</x-space-layout>
