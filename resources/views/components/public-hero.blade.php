{{--
    Bandeau sombre en haut d'une page publique (FAQ, À propos, Contact), à
    utiliser avec <x-public-layout over-hero>. Le contenu est le sous-titre.

    <x-public-hero badge="Questions fréquentes" title="Comment pouvons-nous vous aider ?"> ... </x-public-hero>
--}}
@props(['badge', 'title'])

<section class="relative overflow-hidden bg-gray-900 pt-20">
    <div class="absolute -top-20 right-0 w-[30rem] h-[30rem] rounded-full bg-brand-500/20 blur-3xl pointer-events-none" aria-hidden="true"></div>
    <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-24 lg:pt-16 lg:pb-28 text-center">
        <span class="inline-block px-4 py-1.5 rounded-full bg-white/10 text-brand-300 text-sm font-medium mb-5">{{ $badge }}</span>
        <h1 class="text-4xl md:text-5xl font-bold text-white mb-5 leading-tight">{{ $title }}</h1>
        <p class="text-lg text-gray-300 max-w-2xl mx-auto">{{ $slot }}</p>
    </div>
    <svg class="absolute bottom-0 inset-x-0 w-full h-12 lg:h-20" viewBox="0 0 1440 120" fill="none" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 120L60 110C120 100 240 80 360 70C480 60 600 60 720 65C840 70 960 80 1080 85C1200 90 1320 90 1380 90L1440 90V120H0Z" fill="#f9fafb" />
    </svg>
</section>
