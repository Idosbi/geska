{{-- Bouton principal GesKa : dégradé orange de la maquette (#f97316 → #ea580c) --}}
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 px-5 py-3 bg-gradient-to-br from-brand-500 to-brand-600 border border-transparent rounded-xl font-semibold text-sm text-white hover:shadow-lg hover:shadow-brand-500/30 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 disabled:opacity-50 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
