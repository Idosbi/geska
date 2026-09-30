{{-- À propos (docs/regles-et-parcours.md, section 13) --}}
@php
    $values = [
        ['icon' => 'eye', 'title' => 'Transparence', 'text' => 'Un statut clair pour chaque objet vérifié : signalé, déjà enregistré ou inconnu.'],
        ['icon' => 'shield-check', 'title' => 'Sécurité', 'text' => "Vérifier avant d'acheter, pour ne jamais financer un vol sans le savoir."],
        ['icon' => 'heart-handshake', 'title' => 'Solidarité', 'text' => "Une communauté qui s'entraide pour rendre les objets à leurs propriétaires."],
        ['icon' => 'smartphone', 'title' => 'Accessibilité', 'text' => 'Un service simple, gratuit et utilisable par tous, sans compétence technique.'],
    ];
    $partners = [
        ['icon' => 'store', 'label' => 'Marchés & commerces locaux', 'box' => 'bg-amber-100 text-amber-600'],
        ['icon' => 'badge-check', 'label' => "Forces de l'ordre & sécurité", 'box' => 'bg-blue-100 text-blue-600'],
        ['icon' => 'landmark', 'label' => 'Mairies & autorités locales', 'box' => 'bg-green-100 text-green-600'],
        ['icon' => 'wifi', 'label' => 'Opérateurs mobiles', 'box' => 'bg-purple-100 text-purple-600'],
    ];
@endphp

<x-public-layout title="À propos" active="about" over-hero>
    <x-public-hero badge="À propos de GesKa" title="Chaque objet perdu mérite une seconde chance">
        GesKa est né d'un constat simple : au Burkina Faso, retrouver un objet perdu ou vérifier qu'un appareil
        qu'on s'apprête à acheter n'est pas volé relève encore trop souvent du hasard. Nous construisons la plateforme qui change ça.
    </x-public-hero>

    {{-- Notre mission --}}
    <section class="py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-2 gap-12 items-center">
            <div class="grid grid-cols-3 gap-4" aria-hidden="true">
                @foreach (['smartphone' => 'Téléphones', 'laptop' => 'Ordinateurs', 'id-card' => "Pièces d'identité"] as $icon => $label)
                    <div class="bg-white rounded-2xl shadow-lg p-6 text-center">
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-600 mx-auto mb-3 flex items-center justify-center">
                            <x-lucide :name="$icon" class="w-7 h-7 text-white" />
                        </div>
                        <p class="text-sm font-medium text-gray-700">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
            <div>
                <h2 class="text-3xl md:text-4xl font-bold text-gray-800 mb-4">Notre mission</h2>
                <p class="text-gray-600 text-lg mb-4">
                    Un téléphone égaré au marché, une CNIB oubliée dans un taxi, un ordinateur qu'on hésite à acheter d'occasion :
                    des situations vécues chaque jour au Burkina Faso, sans endroit fiable où chercher ou vérifier.
                </p>
                <p class="text-gray-600 text-lg">
                    GesKa centralise les déclarations d'objets perdus et trouvés, les rapproche automatiquement, et permet à chacun
                    de vérifier un numéro en quelques secondes. Notre objectif : redonner confiance dans les échanges du quotidien.
                </p>
            </div>
        </div>
    </section>

    {{-- Nos valeurs --}}
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-800 mb-4">Nos valeurs</h2>
                <p class="text-gray-600 text-lg">Ce qui guide chacune de nos décisions</p>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach ($values as $value)
                    <div class="rounded-2xl p-6 text-center shadow-lg border border-gray-100">
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-600 mx-auto mb-4 flex items-center justify-center">
                            <x-lucide :name="$value['icon']" class="w-7 h-7 text-white" />
                        </div>
                        <h3 class="font-bold text-gray-800 mb-2">{{ $value['title'] }}</h3>
                        <p class="text-sm text-gray-600">{{ $value['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Chiffres clés (comptages réels, App\Support\PublicStats) --}}
    <section class="py-16 bg-gray-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 md:grid-cols-4 gap-6">
            @foreach ($stats as $stat)
                <div class="rounded-2xl p-6 text-center bg-white/5 border border-white/10">
                    <div class="text-3xl md:text-4xl font-bold mb-2 text-brand-400" data-stat>{{ number_format($stat['value'], 0, ',', ' ') }}</div>
                    <div class="text-sm text-gray-300">{{ $stat['label'] }}</div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Notre équipe --}}
    <section class="py-20">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-600 mx-auto mb-6 flex items-center justify-center">
                <x-lucide name="users" class="w-8 h-8 text-white" />
            </div>
            <h2 class="text-3xl md:text-4xl font-bold text-gray-800 mb-4">Une équipe engagée localement</h2>
            <p class="text-gray-600 text-lg">
                GesKa est porté par une petite équipe basée au Burkina Faso, convaincue que la technologie peut résoudre des problèmes
                très concrets du quotidien. Nous grandissons pas à pas, à l'écoute de notre communauté, avec un objectif constant :
                mériter votre confiance à chaque déclaration et chaque vérification.
            </p>
        </div>
    </section>

    {{-- Partenaires --}}
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-800 mb-4">Avec qui nous collaborons</h2>
                <p class="text-gray-600 text-lg max-w-2xl mx-auto">Les acteurs qui font la vie quotidienne au Burkina Faso</p>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach ($partners as $partner)
                    <div class="bg-gray-50 rounded-2xl p-6 text-center border border-gray-100">
                        <div class="w-14 h-14 rounded-2xl mx-auto mb-4 flex items-center justify-center {{ $partner['box'] }}">
                            <x-lucide :name="$partner['icon']" class="w-7 h-7" />
                        </div>
                        <h3 class="font-semibold text-gray-800 text-sm">{{ $partner['label'] }}</h3>
                    </div>
                @endforeach
            </div>
            <p class="text-center text-sm text-gray-400 mt-10">Ces collaborations se construisent à mesure que GesKa se développe.</p>
        </div>
    </section>

    <section class="py-14 bg-gray-900">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-4">Rejoignez la communauté GesKa</h2>
            <p class="text-gray-300 text-lg mb-8">Déclarez, vérifiez, retrouvez : chaque nouveau membre rend le réseau plus utile pour tous.</p>
            @auth
                <a href="{{ route('dashboard') }}" class="inline-block px-10 py-4 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold text-lg hover:shadow-lg hover:shadow-brand-500/30 transition">Aller à mon espace</a>
            @else
                <a href="{{ route('register') }}" class="inline-block px-10 py-4 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold text-lg hover:shadow-lg hover:shadow-brand-500/30 transition">Créer mon compte gratuitement</a>
            @endauth
        </div>
    </section>
</x-public-layout>
