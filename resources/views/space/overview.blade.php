{{-- Vue d'ensemble de l'espace citoyen ou autorité (docs/regles-et-parcours.md, sections 12 et 15) --}}
<x-space-layout title="Vue d'ensemble" active="overview">
    @php
        $isAuthority = $user->isAuthority();
        $statCards = collect([
            ['key' => 'lost', 'label' => $isAuthority ? 'Perdus / volés' : 'Objets perdus', 'icon' => 'search', 'route' => 'lost', 'box' => 'bg-red-100', 'color' => 'text-red-600'],
            ['key' => 'mine', 'label' => "C'est à moi", 'icon' => 'badge-check', 'route' => 'mine', 'box' => 'bg-blue-100', 'color' => 'text-blue-600'],
            ['key' => 'found', 'label' => $isAuthority ? 'Saisis / trouvés' : 'Objets trouvés', 'icon' => 'package-check', 'route' => 'found', 'box' => 'bg-green-100', 'color' => 'text-green-600'],
            ['key' => 'returned', 'label' => 'Objets restitués', 'icon' => 'handshake', 'route' => 'returned', 'box' => 'bg-amber-100', 'color' => 'text-amber-600'],
        ])->reject(fn ($card) => $isAuthority && $card['key'] === 'mine');
    @endphp

    {{-- Profil (pas d'email ici : il n'apparaît que sur Mon profil) --}}
    <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 flex flex-col md:flex-row items-center gap-6">
        <x-avatar :user="$user" class="w-24 h-24 text-3xl" />
        <div class="text-center md:text-left">
            <p class="text-2xl font-bold text-gray-800">{{ $user->name }}</p>
            @if ($isAuthority)
                <p class="mt-1 inline-flex items-center gap-1.5 text-sm font-medium text-indigo-700">
                    <x-lucide name="shield-check" class="w-4 h-4" /> Compte officiel · {{ $user->city }}
                </p>
            @else
                <p class="text-sm text-gray-400 mt-1">Membre depuis {{ $user->created_at->isoFormat('MMMM YYYY') }}</p>
            @endif
        </div>
    </div>

    {{-- Vérification rapide d'un numéro --}}
    <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8 mb-8">
        <h2 class="text-xl font-bold text-gray-800">Vérifier un objet</h2>
        <p class="text-sm text-gray-500 mt-1 mb-6">Vérifiez si un objet a été déclaré perdu ou volé, par son numéro exact.</p>

        <x-verify-form :action="space_route('home')" :error="$errors->first('identifier') ?: null" />

        @if ($result)
            <x-verification-result :result="$result" class="mt-6">
                {{-- Autorité : la déclaration trouvée et son déclarant (section 9) --}}
                @if ($result->declaration && $user->isAuthority())
                    <x-verification-details :declaration="$result->declaration" />
                    @if ($result->hasRegisteredOwner())
                        <x-verification-details :declaration="$result->ownerRecord" />
                    @endif
                @endif
            </x-verification-result>
        @endif
    </section>

    {{-- Compteurs --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
        @foreach ($statCards as $card)
            <a href="{{ space_route($card['route']) }}" class="bg-white rounded-2xl shadow-lg p-6 hover:shadow-xl transition-shadow flex items-center gap-4">
                <div class="w-14 h-14 rounded-xl flex items-center justify-center {{ $card['box'] }}">
                    <x-lucide :name="$card['icon']" :class="'w-7 h-7 '.$card['color']" />
                </div>
                <div>
                    <div class="text-3xl font-bold text-gray-800" data-count="{{ $card['key'] }}">{{ $counts[$card['key']] }}</div>
                    <div class="text-gray-500">{{ $card['label'] }}</div>
                </div>
            </a>
        @endforeach
    </div>

    <div class="my-8">
        <a href="{{ space_route('declare') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-medium text-sm hover:shadow-lg hover:shadow-brand-500/30 transition">
            <x-lucide name="plus" class="w-4 h-4" /> Nouvelle déclaration
        </a>
    </div>

    {{-- Notifications récentes --}}
    <section class="bg-white rounded-2xl shadow-lg py-4">
        <div class="flex items-center justify-between px-6 mb-2">
            <h2 class="text-lg font-bold text-gray-800">Notifications récentes</h2>
            <a href="{{ space_route('inbox') }}" class="text-sm text-brand-600 hover:underline">Tout voir</a>
        </div>
        @forelse ($recentNotifications as $notification)
            <x-notification-item :notification="$notification" compact />
        @empty
            <div class="text-center py-8 text-gray-400">
                <x-lucide name="bell-off" class="w-8 h-8 mx-auto mb-2 opacity-50" />
                <p class="text-sm">Aucune notification pour le moment</p>
            </div>
        @endforelse
    </section>

    @if ($onboarding)
        <x-onboarding :user="$user" :replay="$onboarding === 'replay'" />
    @endif
</x-space-layout>
