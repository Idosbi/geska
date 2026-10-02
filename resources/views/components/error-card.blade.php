{{--
    Carte d'une page d'erreur (voir x-error-page) : code, icône, titre, explication
    et boutons pour repartir. Ne dépend ni de la session ni de la base.
--}}
@props(['code', 'title', 'icon' => 'circle-alert', 'actions' => null])

<section class="py-16 md:py-24" data-error="{{ $code }}">
    <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-2xl shadow-lg p-8 md:p-10 text-center">
            <span class="w-16 h-16 mx-auto mb-5 rounded-2xl bg-brand-100 text-brand-600 flex items-center justify-center">
                <x-lucide :name="$icon" class="w-8 h-8" />
            </span>
            <p class="text-sm font-semibold text-brand-600 mb-2">Erreur {{ $code }}</p>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800 mb-4">{{ $title }}</h1>
            <div class="text-gray-600 leading-relaxed space-y-3">{{ $slot }}</div>

            @if ($actions)
                <div class="mt-8 flex flex-col sm:flex-row sm:flex-wrap sm:justify-center gap-3">{{ $actions }}</div>
            @endif
        </div>
    </div>
</section>
