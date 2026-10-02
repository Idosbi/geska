{{-- Boutons communs des pages d'erreur : repartir vers son espace (ou l'accueil), vérifier un numéro --}}
@php
    $primary = 'px-5 py-3 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 hover:shadow-lg hover:shadow-brand-500/30 transition';
    $secondary = 'px-5 py-3 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold inline-flex items-center justify-center gap-2 hover:bg-gray-50 transition-colors';
@endphp

@auth
    <a href="{{ route('dashboard') }}" class="{{ $primary }}"><x-lucide name="layout-dashboard" class="w-4 h-4" /> Mon espace</a>
    <a href="{{ route('home') }}" class="{{ $secondary }}"><x-lucide name="house" class="w-4 h-4" /> Accueil</a>
@else
    <a href="{{ route('home') }}" class="{{ $primary }}"><x-lucide name="house" class="w-4 h-4" /> Retour à l'accueil</a>
    <a href="{{ route('verify') }}" class="{{ $secondary }}"><x-lucide name="search-check" class="w-4 h-4" /> Vérifier un numéro</a>
@endauth
