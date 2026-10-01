{{--
    Layout commun des espaces connectés (citoyen, puis autorité) :
    sidebar pilotée par le rôle (App\Support\SpaceMenu), barre du haut avec la
    cloche de notifications, message de confirmation après redirection.

    <x-space-layout title="Objets perdus" active="lost"> ... </x-space-layout>
    - title  : titre de la page (barre du haut + onglet du navigateur)
    - active : clé de l'entrée de menu à mettre en évidence (voir SpaceMenu)
--}}
@props(['title', 'active' => null])

@php
    $user = auth()->user();
    $menu = \App\Support\SpaceMenu::for($user);
    $counts = \App\Support\SpaceMenu::counts($user);
    $profileRoute = \App\Support\SpaceMenu::profileRoute($user);
    $unreadCount = $user->unreadNotifications()->count();
    $bellNotifications = $user->notifications()->latest()->limit(10)->get();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} — {{ config('app.name', 'GesKa') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=poppins:300,400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full bg-gray-50 font-sans text-gray-900 antialiased">
        <div x-data="{ sidebarOpen: false }" class="h-full flex">

            {{-- Fond sombre derrière la sidebar ouverte sur mobile --}}
            <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
                 class="fixed inset-0 z-30 bg-gray-900/50 md:hidden" style="display: none"></div>

            {{-- ===================== SIDEBAR ===================== --}}
            <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                   class="fixed md:static inset-y-0 left-0 z-40 w-72 bg-white border-r border-gray-100 flex flex-col transition-transform duration-200 md:translate-x-0">

                {{-- Logo : tableau de bord de l'espace, jamais le site public (on n'en sort que par « Déconnexion ») --}}
                <a href="{{ route(auth()->user()->homeRoute()) }}" data-logo class="h-[68px] flex items-center px-6 border-b border-gray-100 flex-shrink-0">
                    <x-application-logo class="text-2xl" />
                </a>

                <nav class="flex-1 overflow-y-auto px-4 py-6 space-y-5" aria-label="Menu de l'espace">
                    @foreach ($menu as $section)
                    <div class="space-y-1">
                    @if ($section['title'])
                        <p class="px-3.5 pb-1 text-[11px] font-semibold uppercase tracking-wider text-gray-400">{{ $section['title'] }}</p>
                    @endif
                    @foreach ($section['items'] as $item)
                        @php $isActive = $item['key'] === $active; @endphp
                        <a href="{{ route($item['route']) }}" data-menu="{{ $item['key'] }}"
                           @if ($isActive) aria-current="page" @endif
                           @class([
                               'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors',
                               'bg-brand-50 text-brand-700 font-semibold' => $isActive,
                               'text-gray-500 hover:bg-gray-50 hover:text-gray-700' => ! $isActive,
                           ])>
                            <x-lucide :name="$item['icon']" :class="$isActive ? 'w-[18px] h-[18px] text-brand-500' : 'w-[18px] h-[18px]'" />
                            <span>{{ $item['label'] }}</span>
                            @isset($item['count'])
                                <span class="ml-auto text-xs text-gray-400">{{ $counts[$item['count']] }}</span>
                            @endisset
                        </a>
                    @endforeach
                    </div>
                    @endforeach
                </nav>

                <div class="p-4 border-t border-gray-100 flex-shrink-0">
                    @if ($user->isAuthority())
                        <div class="flex items-center gap-3 px-2 py-1.5 mb-3">
                            <x-avatar :user="$user" class="w-9 h-9 text-xs" />
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-gray-700 truncate">{{ $user->name }}</span>
                                <span class="block text-xs text-indigo-600">Compte officiel</span>
                            </span>
                        </div>
                    @endif
                    @if ($profileRoute)
                        <a href="{{ route($profileRoute) }}" class="group flex items-center gap-3 px-2 py-1.5 mb-3 rounded-xl hover:bg-gray-50 transition-colors">
                            <x-avatar :user="$user" class="w-9 h-9 text-xs" />
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-gray-700 truncate">{{ $user->name }}</span>
                                <span class="block text-xs text-brand-600 group-hover:underline">Voir mon profil</span>
                            </span>
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 font-medium hover:bg-gray-200 transition-colors flex items-center justify-center gap-2 text-sm">
                            <x-lucide name="log-out" class="w-4 h-4" /> Déconnexion
                        </button>
                    </form>
                </div>
            </aside>

            {{-- ===================== CONTENU ===================== --}}
            <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden">

                <header class="bg-white border-b border-gray-100 flex items-center justify-between px-4 sm:px-6 h-[68px] flex-shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <button type="button" @click="sidebarOpen = true" class="md:hidden p-2.5 rounded-xl border border-gray-200 hover:bg-gray-50" aria-label="Ouvrir le menu">
                            <x-lucide name="menu" class="w-5 h-5 text-gray-700" />
                        </button>
                        <h1 class="font-bold text-lg text-gray-800 truncate">{{ $title }}</h1>
                    </div>

                    {{-- Cloche : notifications les plus récentes --}}
                    <div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false">
                        <button type="button" @click="open = ! open" class="relative p-2.5 rounded-xl hover:bg-gray-50" aria-label="Notifications">
                            <x-lucide name="bell" class="w-5 h-5 text-gray-600" />
                            @if ($unreadCount)
                                <span class="absolute top-1 right-1 bg-red-500 text-white text-[10px] font-bold rounded-full min-w-[16px] h-4 flex items-center justify-center px-1" data-unread>
                                    {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                                </span>
                            @endif
                        </button>

                        <div x-show="open" x-transition @click.outside="open = false" style="display: none"
                             class="absolute right-0 mt-2 w-80 max-w-[90vw] bg-white rounded-xl shadow-xl border border-gray-100 z-50 max-h-96 overflow-y-auto">
                            <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between sticky top-0 bg-white">
                                <span class="font-semibold text-gray-800 text-sm">Notifications</span>
                                @if ($unreadCount)
                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        <button type="submit" class="text-xs text-brand-600 hover:underline">Tout marquer lu</button>
                                    </form>
                                @endif
                            </div>
                            @forelse ($bellNotifications as $notification)
                                <x-notification-item :notification="$notification" />
                            @empty
                                <div class="text-center py-10 text-gray-400 px-4">
                                    <x-lucide name="bell-off" class="w-8 h-8 mx-auto mb-2 opacity-50" />
                                    <p class="text-sm">Aucune notification</p>
                                </div>
                            @endforelse
                            @unless ($user->isAdmin())
                                <a href="{{ space_route('inbox') }}" class="block text-center text-sm font-medium text-brand-600 hover:bg-gray-50 py-3 border-t border-gray-100 sticky bottom-0 bg-white">
                                    Tout voir dans la boîte de réception
                                </a>
                            @endunless
                        </div>
                    </div>
                </header>

                <main class="flex-1 overflow-y-auto px-4 sm:px-6 lg:px-8 py-8">
                    {{-- Message de confirmation après une redirection (->with('status', ...)) --}}
                    @if (session('status'))
                        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" x-transition
                             class="mb-6 flex items-center gap-3 px-4 py-3 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm" role="status">
                            <x-lucide name="circle-check" class="w-5 h-5 flex-shrink-0" />
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    {{-- Action refusée par une règle métier (restitution, statut...) --}}
                    @if ($errors->hasAny(['restitution', 'status']))
                        <div class="mb-6 flex items-center gap-3 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm" role="alert">
                            <x-lucide name="circle-alert" class="w-5 h-5 flex-shrink-0" />
                            <span>{{ $errors->first('restitution') ?: $errors->first('status') }}</span>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>

        {{-- Outils globaux (stores Alpine de resources/js/app.js) --}}
        <x-confirm-dialog />
        <x-image-viewer />
    </body>
</html>
