{{--
    Layout du site public (docs/regles-et-parcours.md, section 13) : navbar,
    pied de page, message de confirmation, outils globaux (confirmation, photo).

    <x-public-layout title="Vérifier un numéro" active="verify"> ... </x-public-layout>
    - title    : titre de l'onglet (absent sur l'accueil)
    - active   : clé du lien de navigation à mettre en évidence
    - overHero : la page commence par un hero sombre ; la navbar y flotte
                 transparente et devient opaque au défilement
--}}
@props(['title' => null, 'active' => null, 'overHero' => false])

@php
    $user = auth()->user();

    // Liens de la navbar ; une page pas encore construite n'apparaît pas
    $links = collect([
        ['key' => 'browse', 'route' => 'browse', 'label' => 'Parcourir', 'icon' => 'layout-grid'],
        ['key' => 'verify', 'route' => 'verify', 'label' => 'Vérifier', 'icon' => 'search-check'],
        ['key' => 'faq', 'route' => 'faq', 'label' => 'FAQ', 'icon' => 'circle-help'],
        ['key' => 'about', 'route' => 'about', 'label' => 'À propos', 'icon' => 'info'],
        ['key' => 'contact', 'route' => 'contact', 'label' => 'Contact', 'icon' => 'mail'],
    ])->filter(fn ($link) => Route::has($link['route']));

    // Barre du haut : sans « Parcourir » ni « Vérifier » (on y accède depuis le moteur
    // de recherche de l'accueil et le pied de page)
    $navLinks = $links->reject(fn ($link) => in_array($link['key'], ['browse', 'verify'], true));

    // "Déclarer" (pied de page ; barre du haut pour un compte connecté) : visiteur →
    // connexion (middleware auth), citoyen ou autorité → le formulaire de son
    // espace ; jamais pour l'admin
    $canDeclare = ! $user || ! $user->isAdmin();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' — ' : '' }}{{ config('app.name', 'GesKa') }}{{ $title ? '' : ' — Objets perdus, trouvés et vérifiés au Burkina Faso' }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=poppins:300,400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased bg-gray-50">
        {{-- ===================== NAVBAR ===================== --}}
        <nav x-data="{ scrolled: false, menuOpen: false }" x-init="scrolled = window.scrollY > 20"
             @scroll.window="scrolled = window.scrollY > 20"
             @if ($overHero)
                 :class="(scrolled || menuOpen) ? 'bg-white/95 backdrop-blur border-gray-100 shadow-sm' : 'bg-transparent border-transparent'"
             @endif
             @class(['fixed top-0 inset-x-0 z-50 border-b transition-colors duration-300',
                     'bg-white/95 backdrop-blur border-gray-100 shadow-sm' => ! $overHero])
             aria-label="Navigation principale">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between gap-6">
                <a href="{{ route('home') }}" data-logo
                   @if ($overHero) :class="(scrolled || menuOpen) ? 'text-gray-800' : 'text-white'" @endif
                   @class(['font-bold text-2xl tracking-tight transition-colors', 'text-gray-800' => ! $overHero])>
                    Ges<span class="text-brand-500">Ka</span>
                </a>

                {{-- Liens : pilule blanche, comme dans la maquette --}}
                @if ($navLinks->isNotEmpty())
                    <div class="hidden lg:flex items-center gap-0.5 bg-white shadow-sm border border-gray-100 rounded-full px-1.5 py-1.5">
                        @foreach ($navLinks as $link)
                            <a href="{{ route($link['route']) }}" data-nav="{{ $link['key'] }}"
                               @if ($active === $link['key']) aria-current="page" @endif
                               @class(['px-3.5 py-1.5 rounded-full text-sm font-medium transition-colors',
                                       'text-brand-600 font-semibold bg-brand-50' => $active === $link['key'],
                                       'text-gray-700 hover:text-brand-600' => $active !== $link['key']])>
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="hidden lg:flex items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="px-4 py-2.5 rounded-xl bg-white border border-gray-200 text-gray-700 text-sm font-medium hover:bg-gray-50 inline-flex items-center gap-2">
                            <x-lucide name="layout-dashboard" class="w-4 h-4" /> Mon espace
                        </a>
                        @if ($canDeclare)
                            <a href="{{ space_route('declare') }}"
                               class="px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center gap-2 hover:shadow-lg hover:shadow-brand-500/30 transition">
                                <x-lucide name="plus" class="w-4 h-4" /> Déclarer
                            </a>
                        @endif
                    @else
                        {{-- Visiteur : un seul bouton (« Déclarer » le menait aussi à la connexion) --}}
                        <a href="{{ route('login') }}"
                           class="px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center gap-2 hover:shadow-lg hover:shadow-brand-500/30 transition">
                            <x-lucide name="log-in" class="w-4 h-4" /> Se connecter
                        </a>
                    @endauth
                </div>

                <button type="button" @click="menuOpen = ! menuOpen" class="lg:hidden p-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50"
                        :aria-expanded="menuOpen" aria-label="Menu">
                    <x-lucide name="menu" class="w-5 h-5 text-gray-700" />
                </button>
            </div>

            {{-- Menu mobile --}}
            <div x-show="menuOpen" x-transition style="display: none" @click.outside="menuOpen = false" class="lg:hidden bg-white border-t border-gray-100">
                <div class="px-4 py-3 space-y-1">
                    @foreach ($navLinks as $link)
                        <a href="{{ route($link['route']) }}"
                           @class(['flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium',
                                   'bg-brand-50 text-brand-700' => $active === $link['key'],
                                   'text-gray-700 hover:bg-gray-50' => $active !== $link['key']])>
                            <x-lucide :name="$link['icon']" class="w-4 h-4" /> {{ $link['label'] }}
                        </a>
                    @endforeach
                    <div class="pt-2 mt-2 border-t border-gray-100 grid grid-cols-2 gap-2">
                        @auth
                            <a href="{{ route('dashboard') }}" class="px-4 py-2.5 rounded-xl border border-gray-200 text-gray-700 text-sm font-medium text-center">Mon espace</a>
                            @if ($canDeclare)
                                <a href="{{ space_route('declare') }}" class="px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold text-center">Déclarer</a>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="col-span-2 px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold text-center">Se connecter</a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>

        <main @class(['pt-20' => ! $overHero])>
            @if (session('status'))
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 {{ $overHero ? 'pt-24' : 'pt-6' }}">
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" x-transition
                         class="flex items-center gap-3 px-4 py-3 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm" role="status">
                        <x-lucide name="circle-check" class="w-5 h-5 flex-shrink-0" />
                        <span>{{ session('status') }}</span>
                    </div>
                </div>
            @endif

            {{ $slot }}
        </main>

        {{-- ===================== PIED DE PAGE ===================== --}}
        <footer class="bg-gray-900 text-gray-300 py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid sm:grid-cols-2 md:grid-cols-4 gap-8 mb-10">
                    <div>
                        <p class="font-bold text-2xl tracking-tight text-white mb-3">Ges<span class="text-brand-500">Ka</span></p>
                        <p class="text-sm text-gray-400">Objets perdus, trouvés et vérifiés au Burkina Faso.</p>
                    </div>
                    <div>
                        <h2 class="font-semibold text-white mb-4">Services</h2>
                        <ul class="space-y-2 text-sm">
                            @if ($canDeclare)
                                <li><a href="{{ space_route('declare', ['type' => 'lost']) }}" class="hover:text-brand-400 transition-colors">Déclarer une perte</a></li>
                                <li><a href="{{ space_route('declare', ['type' => 'found']) }}" class="hover:text-brand-400 transition-colors">Déclarer un objet trouvé</a></li>
                            @endif
                            @if (Route::has('verify'))
                                <li><a href="{{ route('verify') }}" class="hover:text-brand-400 transition-colors">Vérifier un numéro</a></li>
                            @endif
                        </ul>
                    </div>
                    <div>
                        <h2 class="font-semibold text-white mb-4">Liens utiles</h2>
                        <ul class="space-y-2 text-sm">
                            @foreach ($links->whereIn('key', ['browse', 'faq', 'about', 'contact']) as $link)
                                <li><a href="{{ route($link['route']) }}" class="hover:text-brand-400 transition-colors">{{ $link['label'] }}</a></li>
                            @endforeach
                            @guest
                                <li><a href="{{ route('register') }}" class="hover:text-brand-400 transition-colors">Créer un compte</a></li>
                            @endguest
                        </ul>
                    </div>
                    <div>
                        <h2 class="font-semibold text-white mb-4">Contact</h2>
                        <ul class="space-y-2 text-sm">
                            <li class="flex items-center gap-2"><x-lucide name="mail" class="w-4 h-4" /> {{ config('geska.contact.email') }}</li>
                            <li class="flex items-center gap-2"><x-lucide name="map-pin" class="w-4 h-4" /> Ouagadougou, Burkina Faso</li>
                        </ul>
                    </div>
                </div>
                <div class="border-t border-gray-800 pt-6 text-center text-sm text-gray-500">
                    © {{ now()->year }} GesKa. Tous droits réservés.
                </div>
            </div>
        </footer>

        <x-confirm-dialog />
        <x-image-viewer />
    </body>
</html>
