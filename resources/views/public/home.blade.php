{{-- Accueil du site public (docs/regles-et-parcours.md, section 13) --}}
@php
    $helps = [
        ['icon' => 'smartphone', 'q' => 'Comment trouver son IMEI ?',
         'a' => "Composez *#06# sur le clavier du téléphone : l'IMEI s'affiche à l'écran. Si le téléphone est perdu, il est inscrit sur le carton d'emballage ou la facture."],
        ['icon' => 'laptop', 'q' => 'Comment trouver son adresse MAC ?',
         'a' => "Dans les paramètres Wi-Fi de l'ordinateur (section « À propos » ou « État »). Elle figure souvent aussi sur l'étiquette sous l'ordinateur."],
    ];
@endphp

<x-public-layout over-hero>
    {{-- ===================== HERO ===================== --}}
    <section class="relative overflow-hidden bg-gray-900 pt-20">
        {{-- Halo chaud derrière l'illustration --}}
        <div class="absolute -top-20 right-0 w-[36rem] h-[36rem] rounded-full bg-brand-500/20 blur-3xl pointer-events-none" aria-hidden="true"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-28 lg:pt-20 lg:pb-36">
            <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
                <div class="text-center lg:text-left">
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold text-white leading-tight mb-4">
                        Retrouvez ce qui vous appartient
                    </h1>
                    <p class="text-lg md:text-xl text-gray-300 max-w-lg mx-auto lg:mx-0 mb-8">
                        Déclarez un objet perdu ou trouvé, et vérifiez un téléphone, un ordinateur ou une pièce d'identité avant de l'acheter.
                    </p>
                    <x-verify-form :action="route('verify')" variant="hero" class="max-w-xl mx-auto lg:mx-0 text-left" />
                </div>

                {{-- Illustration : les 3 catégories d'objets de GesKa --}}
                <div class="order-first lg:order-last flex justify-center" aria-hidden="true">
                    <div class="relative w-56 h-56 lg:w-80 lg:h-80">
                        <div class="absolute inset-0 m-auto w-32 h-32 lg:w-40 lg:h-40 rounded-3xl bg-gradient-to-br from-brand-500 to-brand-600 shadow-2xl shadow-brand-500/40 flex items-center justify-center animate-float">
                            <x-lucide name="smartphone" class="w-14 h-14 lg:w-16 lg:h-16 text-white" />
                            <span class="absolute -top-3 -right-3 w-10 h-10 rounded-full bg-white shadow-lg flex items-center justify-center">
                                <x-lucide name="check" class="w-5 h-5 text-green-600" />
                            </span>
                            <span class="absolute -bottom-3 -left-3 w-9 h-9 rounded-full bg-white shadow-lg flex items-center justify-center">
                                <x-lucide name="map-pin" class="w-4 h-4 text-brand-500" />
                            </span>
                        </div>
                        <div class="hidden lg:flex absolute top-0 left-0 w-20 h-20 rounded-2xl bg-white/10 border border-white/10 backdrop-blur items-center justify-center animate-float [animation-delay:1.5s]">
                            <x-lucide name="id-card" class="w-9 h-9 text-white" />
                        </div>
                        <div class="hidden lg:flex absolute bottom-0 right-0 w-20 h-20 rounded-2xl bg-white/10 border border-white/10 backdrop-blur items-center justify-center animate-float [animation-delay:3s]">
                            <x-lucide name="laptop" class="w-9 h-9 text-white" />
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bandeau de confiance --}}
            <div class="flex flex-wrap items-center justify-center lg:justify-start gap-x-6 gap-y-2 mt-12 text-sm text-gray-300">
                <span class="inline-flex items-center gap-2"><x-lucide name="badge-check" class="w-4 h-4 text-green-400" /> Vérification gratuite</span>
                <span class="inline-flex items-center gap-2"><x-lucide name="map-pin" class="w-4 h-4 text-brand-400" /> {{ count(config('geska.cities')) }} villes couvertes</span>
                <span class="inline-flex items-center gap-2"><x-lucide name="landmark" class="w-4 h-4 text-indigo-300" /> Police &amp; Gendarmerie partenaires</span>
            </div>
        </div>

        {{-- Vague de transition vers la section suivante --}}
        <svg class="absolute bottom-0 inset-x-0 w-full h-16 lg:h-24" viewBox="0 0 1440 120" fill="none" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 120L60 110C120 100 240 80 360 70C480 60 600 60 720 65C840 70 960 80 1080 85C1200 90 1320 90 1380 90L1440 90V120H0Z" fill="#f9fafb" />
        </svg>
    </section>

    {{-- ===================== COMMENT ÇA MARCHE ===================== --}}
    <section class="py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-800 mb-4">Comment ça marche ?</h2>
                <p class="text-gray-600 text-lg max-w-2xl mx-auto">
                    Retrouvez l'IMEI de votre téléphone ou l'adresse MAC de votre ordinateur pour déclarer un objet perdu ou vérifier un appareil.
                </p>
            </div>

            <div class="max-w-2xl mx-auto space-y-3">
                @foreach ($helps as $help)
                    <details class="group bg-white rounded-2xl shadow-lg overflow-hidden">
                        <summary class="cursor-pointer list-none flex items-center justify-between gap-4 p-6 font-semibold text-gray-800">
                            <span class="flex items-center gap-3">
                                <x-lucide :name="$help['icon']" class="w-5 h-5 text-brand-500 flex-shrink-0" /> {{ $help['q'] }}
                            </span>
                            <x-lucide name="chevron-down" class="w-5 h-5 text-gray-400 transition-transform group-open:rotate-180 flex-shrink-0" />
                        </summary>
                        <p class="px-6 pb-6 text-gray-600 text-sm leading-relaxed">{{ $help['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===================== STATISTIQUES ===================== --}}
    <section class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 md:grid-cols-4 gap-6">
            @foreach ($stats as $stat)
                <div class="rounded-2xl p-6 text-center bg-gradient-to-br from-gray-800 to-gray-900 text-white">
                    <div class="text-3xl md:text-4xl font-bold mb-2 text-brand-400" data-stat>{{ number_format($stat['value'], 0, ',', ' ') }}</div>
                    <div class="text-sm text-gray-300">{{ $stat['label'] }}</div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ===================== AVIS (masqués s'il n'y en a aucun) ===================== --}}
    @if ($testimonials->isNotEmpty())
        <section class="py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-12">
                    <h2 class="text-3xl md:text-4xl font-bold text-gray-800 mb-4">Témoignages</h2>
                    <p class="text-gray-600 text-lg">Ce que nos utilisateurs disent de GesKa</p>
                </div>
                <div class="grid md:grid-cols-3 gap-8">
                    @foreach ($testimonials as $testimonial)
                        <figure class="bg-white rounded-2xl p-8 shadow-lg" data-testimonial>
                            <div class="flex items-center gap-1 mb-4" aria-label="{{ $testimonial->rating }} sur 5">
                                @for ($star = 1; $star <= 5; $star++)
                                    <x-lucide name="star" :class="$star <= $testimonial->rating ? 'w-5 h-5 text-amber-400 fill-amber-400' : 'w-5 h-5 text-gray-200'" />
                                @endfor
                            </div>
                            <blockquote class="text-gray-600 mb-6 italic">« {{ $testimonial->message }} »</blockquote>
                            <figcaption class="flex items-center gap-3">
                                <x-avatar :user="$testimonial->user" class="w-12 h-12 text-sm" />
                                <div>
                                    {{-- Prénom et initiale du nom seulement --}}
                                    <div class="font-semibold text-gray-800">{{ $testimonial->user->first_name }} {{ mb_substr($testimonial->user->last_name ?? '', 0, 1) }}.</div>
                                    <div class="text-sm text-gray-500">{{ $testimonial->user->city }}</div>
                                </div>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== APPEL À L'ACTION ===================== --}}
    <section class="py-14 bg-gray-900">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            @auth
                <h2 class="text-3xl md:text-4xl font-bold text-white mb-6">Un objet perdu ou trouvé ?</h2>
                <a href="{{ route('dashboard') }}" class="inline-block px-10 py-4 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold text-lg hover:shadow-lg hover:shadow-brand-500/30 transition">
                    Aller à mon espace
                </a>
            @else
                <h2 class="text-3xl md:text-4xl font-bold text-white mb-6">Prêt à commencer ?</h2>
                <a href="{{ route('register') }}" class="inline-block px-10 py-4 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold text-lg hover:shadow-lg hover:shadow-brand-500/30 transition">
                    Créer mon compte gratuitement
                </a>
            @endauth
        </div>
    </section>
</x-public-layout>
