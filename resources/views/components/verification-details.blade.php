{{--
    Détail d'une vérification positive, réservé à l'autorité : la déclaration
    trouvée (type, lieu, date) et son déclarant (docs/regles-et-parcours.md, section 9).
--}}
@props(['declaration'])

@use('App\Support\Space')

@php $d = $declaration; @endphp

<div class="mt-4 grid sm:grid-cols-2 gap-3" data-verification-details>
    <div class="rounded-xl bg-white/70 border border-gray-100 p-3 text-sm space-y-1">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Déclaration</p>
        <p class="font-semibold text-gray-800">{{ $d->title }}</p>
        <p class="text-gray-600">
            {{ Space::typeLabel($d->type) }} · {{ $d->statusLabel() }}
            @if ($d->is_official)
                · <span class="text-indigo-700 font-medium">Officiel</span>
            @endif
        </p>
        @if ($d->city || $d->location)
            <p class="text-gray-500">{{ collect([$d->city, $d->location])->filter()->join(' — ') }}{{ $d->event_date ? ' • '.$d->event_date->isoFormat('D MMMM YYYY') : '' }}</p>
        @endif
        <p class="text-xs text-gray-400">Déclaré le {{ $d->created_at->isoFormat('D MMMM YYYY') }}</p>
    </div>
    <x-declarant-contact :declaration="$d" class="bg-white/70" />
</div>
