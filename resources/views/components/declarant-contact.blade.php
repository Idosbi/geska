{{--
    Coordonnées du déclarant d'un objet, réservées à l'autorité (et à l'admin)
    (docs/regles-et-parcours.md, section 9 : colonne « Admin / autorité »).

    <x-declarant-contact :declaration="$declaration" />
--}}
@props(['declaration'])

@php $declarant = $declaration->user; @endphp

<div {{ $attributes->class(['rounded-xl bg-gray-50 border border-gray-100 p-3 text-sm space-y-1']) }} data-declarant>
    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Déclarant</p>
    <p class="font-semibold text-gray-800 flex items-center gap-1.5">
        <x-lucide :name="$declarant->isAuthority() ? 'shield-check' : 'user'" class="w-4 h-4 text-brand-600 flex-shrink-0" />
        <span class="truncate">{{ $declarant->name }}</span>
    </p>
    @if ($declarant->phone)
        <a href="tel:{{ $declarant->phone }}" class="flex items-center gap-1.5 text-gray-600 hover:text-brand-600">
            <x-lucide name="phone" class="w-4 h-4 flex-shrink-0" /> {{ $declarant->phone }}
        </a>
    @endif
    <a href="mailto:{{ $declarant->email }}" class="flex items-center gap-1.5 text-gray-600 hover:text-brand-600 min-w-0">
        <x-lucide name="mail" class="w-4 h-4 flex-shrink-0" /> <span class="truncate">{{ $declarant->email }}</span>
    </a>
</div>
