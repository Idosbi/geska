{{-- Erreur interne : page autonome (la session ou la base peuvent être en cause), sans aucun détail technique --}}
<x-error-page code="500" title="Un problème est survenu" icon="server-crash" standalone>
    <p>L'erreur vient de GesKa, pas de vous. Notre équipe en est informée.</p>
    <p class="text-sm text-gray-500">
        Réessayez dans quelques minutes. Si le problème continue, écrivez-nous à
        <a href="mailto:{{ config('geska.contact.email') }}" class="text-brand-600 font-medium hover:underline">{{ config('geska.contact.email') }}</a>.
    </p>

    <x-slot:actions>
        <a href="{{ url('/') }}" class="px-5 py-3 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 hover:shadow-lg hover:shadow-brand-500/30 transition">
            <x-lucide name="house" class="w-4 h-4" /> Retour à l'accueil
        </a>
    </x-slot:actions>
</x-error-page>
