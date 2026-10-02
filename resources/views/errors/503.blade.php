{{-- Maintenance (php artisan down) : page autonome, le site revient bientôt --}}
<x-error-page code="503" title="GesKa est en maintenance" icon="wrench" standalone>
    <p>Nous mettons le site à jour. Il sera de nouveau disponible dans quelques minutes.</p>
    <p class="text-sm text-gray-500">
        Vos déclarations sont conservées. En cas d'urgence — objet volé, pièce perdue — adressez-vous à la police ou à la gendarmerie,
        ou écrivez-nous à <a href="mailto:{{ config('geska.contact.email') }}" class="text-brand-600 font-medium hover:underline">{{ config('geska.contact.email') }}</a>.
    </p>

    <x-slot:actions>
        <a href="{{ url()->current() }}" class="px-5 py-3 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 hover:shadow-lg hover:shadow-brand-500/30 transition">
            <x-lucide name="rotate-cw" class="w-4 h-4" /> Réessayer
        </a>
    </x-slot:actions>
</x-error-page>
