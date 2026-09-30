{{-- Paramètres : une carte par rubrique (docs/regles-et-parcours.md, section 12) --}}
@php
    $sections = [
        auth()->user()->isAuthority()
            ? ['title' => 'Gérer mon compte', 'icon' => 'user-cog', 'route' => 'account',
               'text' => 'Logo et identité du service, téléphone du service, email, mot de passe et notifications.']
            : ['title' => 'Gérer mon compte', 'icon' => 'user-cog', 'route' => 'account',
               'text' => 'Adresse email, numéro de téléphone, mot de passe et moyen de recevoir vos notifications.'],
    ];
@endphp

<x-space-layout title="Paramètres" active="settings">
    <div class="max-w-4xl">
        <p class="text-gray-500 mb-6">Gérez votre compte et vos préférences.</p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($sections as $section)
                <a href="{{ space_route($section['route']) }}" class="group flex items-start gap-4 p-5 bg-white rounded-2xl shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition-all">
                    <div class="w-11 h-11 rounded-xl bg-brand-100 flex items-center justify-center flex-shrink-0">
                        <x-lucide :name="$section['icon']" class="w-5 h-5 text-brand-600" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-semibold text-gray-800">{{ $section['title'] }}</h2>
                            <x-lucide name="chevron-right" class="w-5 h-5 text-gray-300 group-hover:text-brand-500 transition-colors flex-shrink-0" />
                        </div>
                        <p class="text-sm text-gray-500 mt-1">{{ $section['text'] }}</p>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- Zone de danger, à part (un compte autorité est supprimé par l'admin) --}}
        @if (auth()->user()->isCitizen())
        <a href="{{ route('citizen.account-deletion') }}" class="mt-8 flex items-start gap-4 p-5 bg-white rounded-2xl shadow-lg border border-red-100 hover:border-red-200 transition-colors">
            <div class="w-11 h-11 rounded-xl bg-red-100 flex items-center justify-center flex-shrink-0">
                <x-lucide name="user-x" class="w-5 h-5 text-red-600" />
            </div>
            <div>
                <h2 class="font-semibold text-red-700">Supprimer mon compte</h2>
                <p class="text-sm text-gray-500 mt-1">Demande de suppression définitive de votre compte et de vos déclarations, validée par l'équipe GesKa.</p>
            </div>
        </a>
        @endif
    </div>
</x-space-layout>
