{{-- Résultat d'une vérification de numéro (App\Services\VerificationResult) --}}
@props(['result'])

@php $style = $result->classes(); @endphp

<div {{ $attributes->class(['rounded-xl p-5 border flex items-start gap-4', $style['box']]) }} data-verification="{{ $result->outcome->value }}">
    <div class="w-12 h-12 rounded-full flex items-center justify-center flex-shrink-0 {{ $style['badge'] }}">
        <x-lucide :name="$result->icon()" :class="'w-6 h-6 '.$style['icon']" />
    </div>
    <div>
        <p class="font-bold {{ $style['title'] }}">{{ $result->title() }}</p>
        <p class="text-sm text-gray-600 mt-1">{{ $result->message() }}</p>
        {{ $slot }}

        {{-- Citoyen connecté : fiche de l'objet (le déclarant sera prévenu) ; visiteur : invitation --}}
        @if ($result->declaration && $result->outcome->value !== 'owner')
            @auth
                @if (auth()->user()->isCitizen())
                    <a href="{{ route('consult', $result->declaration) }}" data-consult-link
                       class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600 hover:underline">
                        <x-lucide name="file-search" class="w-4 h-4" /> Consulter la fiche de l'objet
                    </a>
                    <p class="text-xs text-gray-400 mt-1">Le déclarant sera prévenu qu'on a consulté sa fiche, sans savoir qui.</p>
                @endif
            @else
                <p class="text-sm text-gray-500 mt-3">
                    <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:underline">Connectez-vous</a>
                    pour consulter la fiche de l'objet et contacter son déclarant.
                </p>
            @endauth
        @endif
    </div>
</div>
