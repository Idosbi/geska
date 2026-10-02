{{-- Session expirée (jeton CSRF périmé) : formulaire resté ouvert trop longtemps --}}
<x-error-page code="419" title="Votre session a expiré" icon="timer-off">
    <p>La page est restée ouverte trop longtemps : par sécurité, votre envoi n'a pas été pris en compte.</p>
    <p class="text-sm text-gray-500">Revenez à la page précédente, rechargez-la, puis recommencez. Rien n'a été enregistré.</p>

    <x-slot:actions>
        <a href="{{ url()->previous() }}" data-retry
           class="px-5 py-3 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 hover:shadow-lg hover:shadow-brand-500/30 transition">
            <x-lucide name="rotate-cw" class="w-4 h-4" /> Revenir et recommencer
        </a>
        <a href="{{ route('home') }}" class="px-5 py-3 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold inline-flex items-center justify-center gap-2 hover:bg-gray-50 transition-colors">
            <x-lucide name="house" class="w-4 h-4" /> Accueil
        </a>
    </x-slot:actions>
</x-error-page>
