{{--
    Pagination en français : « Page X sur Y » + Précédent / Suivant (les
    filtres de l'adresse sont conservés par ->withQueryString()).

    <x-pagination :paginator="$declarations" />
--}}
@props(['paginator'])

@if ($paginator->hasPages())
    <nav {{ $attributes->class(['flex items-center justify-between mt-8']) }} aria-label="Pagination">
        <p class="text-sm text-gray-500">Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</p>
        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="px-4 py-2 rounded-xl border border-gray-200 text-gray-300 text-sm inline-flex items-center gap-1"><x-lucide name="chevron-left" class="w-4 h-4" /> Précédent</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="px-4 py-2 rounded-xl border border-gray-200 bg-white text-gray-700 text-sm hover:bg-gray-50 inline-flex items-center gap-1"><x-lucide name="chevron-left" class="w-4 h-4" /> Précédent</a>
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="px-4 py-2 rounded-xl border border-gray-200 bg-white text-gray-700 text-sm hover:bg-gray-50 inline-flex items-center gap-1">Suivant <x-lucide name="chevron-right" class="w-4 h-4" /></a>
            @else
                <span class="px-4 py-2 rounded-xl border border-gray-200 text-gray-300 text-sm inline-flex items-center gap-1">Suivant <x-lucide name="chevron-right" class="w-4 h-4" /></span>
            @endif
        </div>
    </nav>
@endif
