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

    {{-- Fiche C'est à moi cédée : la chaîne des propriétaires, pour une enquête (section 5 bis) --}}
    @php $previousOwners = $d->type === \App\Enums\DeclarationType::Mine
        ? $d->transfers()->where('status', \App\Enums\TransferStatus::Accepted)->oldest('id')->get()
        : collect(); @endphp
    @if ($previousOwners->isNotEmpty())
        <div class="sm:col-span-2 rounded-xl bg-white/70 border border-gray-100 p-3 text-sm" data-previous-owners>
            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">Propriétaires précédents</p>
            @foreach ($previousOwners as $transfer)
                <p class="text-gray-700">{{ $transfer->from_name }} — cédé à {{ $transfer->to_name }} le {{ $transfer->responded_at->isoFormat('D MMMM YYYY') }}</p>
            @endforeach
        </div>
    @endif
</div>
