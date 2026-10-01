<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' — ' : '' }}{{ config('app.name', 'GesKa') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=poppins:300,400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        {{-- Écrans d'authentification (connexion, inscription, mot de passe oublié) --}}
        <div class="min-h-screen flex flex-col sm:justify-center items-center px-4 py-10 bg-gray-50">
            <a href="{{ route('home') }}" class="text-center">
                <x-application-logo class="text-4xl" />
                <p class="text-sm text-gray-500 mt-1">Objets perdus, trouvés et vérifiés au Burkina Faso</p>
            </a>

            <div class="w-full sm:max-w-md mt-8 p-6 sm:p-8 bg-white shadow-lg rounded-2xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
