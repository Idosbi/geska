{{--
    Limite de fréquence atteinte (routes/web.php : vérifications, « Contacter »,
    réponses, messages à l'équipe). Voulue : on ne doit pouvoir ni énumérer les
    numéros ni spammer les déclarants. Le délai vient de l'en-tête Retry-After.
--}}
@php
    $seconds = (int) ($exception->getHeaders()['Retry-After'] ?? 0);
    $wait = match (true) {
        $seconds <= 0 => 'dans quelques instants',
        $seconds < 60 => 'dans '.$seconds.' '.($seconds > 1 ? 'secondes' : 'seconde'),
        default => 'dans '.ceil($seconds / 60).' '.(ceil($seconds / 60) > 1 ? 'minutes' : 'minute'),
    };
@endphp

<x-error-page code="429" title="Trop de tentatives" icon="hourglass">
    <p>Vous avez fait beaucoup de demandes en peu de temps. Réessayez <strong data-wait>{{ $wait }}</strong>.</p>
    <p class="text-sm text-gray-500">Cette limite protège les déclarants : elle empêche de tester des numéros en série ou d'envoyer des messages en masse. Votre compte n'est pas bloqué.</p>

    <x-slot:actions>
        <a href="{{ url()->previous() }}" data-retry
           class="px-5 py-3 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 hover:shadow-lg hover:shadow-brand-500/30 transition">
            <x-lucide name="arrow-left" class="w-4 h-4" /> Revenir à la page précédente
        </a>
        <a href="{{ route('home') }}" class="px-5 py-3 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold inline-flex items-center justify-center gap-2 hover:bg-gray-50 transition-colors">
            <x-lucide name="house" class="w-4 h-4" /> Accueil
        </a>
    </x-slot:actions>
</x-error-page>
