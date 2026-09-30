{{-- Vue d'ensemble du mini-admin (docs/regles-et-parcours.md, section 14) --}}
@php
    $cards = [
        ['key' => 'deletions', 'label' => 'Demandes de suppression', 'hint' => 'en attente de validation', 'icon' => 'user-x', 'route' => 'admin.deletions', 'box' => 'bg-red-100', 'color' => 'text-red-600'],
        ['key' => 'messages', 'label' => "Messages à l'équipe", 'hint' => 'non lus', 'icon' => 'inbox', 'route' => 'admin.messages', 'box' => 'bg-blue-100', 'color' => 'text-blue-600'],
        ['key' => 'testimonials', 'label' => 'Avis publiés', 'hint' => $hiddenTestimonials.' masqué'.($hiddenTestimonials > 1 ? 's' : ''), 'icon' => 'star', 'route' => 'admin.testimonials', 'box' => 'bg-amber-100', 'color' => 'text-amber-600'],
        ['key' => 'authorities', 'label' => 'Comptes autorité', 'hint' => 'police, gendarmerie', 'icon' => 'shield-check', 'route' => 'admin.authorities', 'box' => 'bg-indigo-100', 'color' => 'text-indigo-600'],
    ];
@endphp

<x-space-layout title="Vue d'ensemble" active="overview">
    <p class="text-gray-500 mb-6">Ce qui attend une action de l'équipe GesKa.</p>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
        @foreach ($cards as $card)
            <a href="{{ route($card['route']) }}" class="bg-white rounded-2xl shadow-lg p-6 hover:shadow-xl transition-shadow flex items-center gap-4">
                <div class="w-14 h-14 rounded-xl flex items-center justify-center flex-shrink-0 {{ $card['box'] }}">
                    <x-lucide :name="$card['icon']" :class="'w-7 h-7 '.$card['color']" />
                </div>
                <div class="min-w-0">
                    <div class="text-3xl font-bold text-gray-800" data-count="{{ $card['key'] }}">{{ $counts[$card['key']] }}</div>
                    <div class="text-gray-700 font-medium">{{ $card['label'] }}</div>
                    <div class="text-xs text-gray-400">{{ $card['hint'] }}</div>
                </div>
            </a>
        @endforeach
    </div>
</x-space-layout>
