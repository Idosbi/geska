{{--
    Page d'erreur HTTP au style du site (docs/regles-et-parcours.md, section 13) :
    resources/views/errors/{code}.blade.php, affichées par Laravel à la place de
    ses pages par défaut.

    <x-error-page code="404" title="Page introuvable" icon="map-pin-off">
        Explication...
        <x-slot:actions> boutons </x-slot:actions>
    </x-error-page>

    - standalone : page autonome, sans navbar ni pied de page — pour les erreurs où
                   la session ou la base peuvent être indisponibles (500, 503)
--}}
@props(['code', 'title', 'icon' => 'circle-alert', 'standalone' => false, 'actions' => null])

@if ($standalone)
    <!DOCTYPE html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <meta name="robots" content="noindex">

            <title>{{ $title }} — {{ config('app.name', 'GesKa') }}</title>
            <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

            <link rel="preconnect" href="https://fonts.bunny.net">
            <link href="https://fonts.bunny.net/css?family=poppins:300,400,500,600,700,800&display=swap" rel="stylesheet" />

            @vite(['resources/css/app.css'])
        </head>
        <body class="font-sans text-gray-900 antialiased bg-gray-50">
            <header class="bg-white border-b border-gray-100 shadow-sm">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center">
                    <a href="{{ url('/') }}" class="font-bold text-2xl tracking-tight text-gray-800">Ges<span class="text-brand-500">Ka</span></a>
                </div>
            </header>
            <main>
                <x-error-card :code="$code" :title="$title" :icon="$icon" :actions="$actions">{{ $slot }}</x-error-card>
            </main>
        </body>
    </html>
@else
    <x-public-layout :title="$title">
        <x-error-card :code="$code" :title="$title" :icon="$icon" :actions="$actions">{{ $slot }}</x-error-card>
    </x-public-layout>
@endif
