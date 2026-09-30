{{--
    Liste dense d'objets pour l'autorité (docs/regles-et-parcours.md, section 15) :
    tableau sur ordinateur, lignes compactes sur mobile (sans défilement horizontal).
    Un clic sur la ligne ouvre la page détails de l'objet quand elle est accessible.

    <x-declarations-table :declarations="$page" />                 listes de l'espace
    <x-declarations-table :declarations="$page" with-declarant />  Parcourir (autorité)
    <x-declarations-table :declarations="$page" admin />           admin : toutes les déclarations
--}}
@props(['declarations', 'withDeclarant' => false, 'admin' => false])

@use('App\Enums\DeclarationStatus')
@use('App\Enums\DeclarationType')

@php
    $viewer = auth()->user();
    // Admin : statut ET déclarant, chaque ligne mène à sa page admin
    $withDeclarant = $withDeclarant || $admin;
    $withStatus = ! $withDeclarant || $admin;
    $withFollow = ! $withDeclarant;

    // Ligne d'un objet : lien (page détails, seulement pour ses propres objets), suivi, date
    $row = function ($d) use ($viewer, $admin) {
        $restitution = $d->restitution();
        $matchCount = $d->relationLoaded('matches') ? $d->matches->count() : 0;

        return [
            'link' => $admin ? route('admin.declarations.show', $d) : ($d->user_id === $viewer->id ? space_route('declarations.show', $d) : null),
            'date' => $d->event_date ?? $d->created_at,
            'follow' => match (true) {
                $restitution && ! $restitution->isCompleted() => ['Restitution en cours', 'text-amber-600', 'handshake'],
                $matchCount > 0 => [$matchCount.' '.($matchCount > 1 ? 'correspondances' : 'correspondance'), 'text-green-600', 'sparkles'],
                default => null,
            },
        ];
    };
@endphp

{{-- Ordinateur : tableau --}}
<div {{ $attributes->class(['hidden md:block bg-white rounded-2xl shadow-lg overflow-hidden']) }}>
    <table class="w-full text-sm" data-table>
        <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">
            <tr>
                <th class="px-4 py-3">Objet</th>
                <th class="px-4 py-3">Numéro</th>
                <th class="px-4 py-3">Lieu</th>
                <th class="px-4 py-3">Date</th>
                @if ($withStatus)
                    <th class="px-4 py-3">Statut</th>
                @endif
                @if ($withDeclarant)
                    <th class="px-4 py-3">Déclarant</th>
                @endif
                @if ($withFollow)
                    <th class="px-4 py-3">Suivi</th>
                @endif
                <th class="px-2 py-3 w-8"><span class="sr-only">Ouvrir</span></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach ($declarations as $d)
                @php ['link' => $link, 'date' => $date, 'follow' => $follow] = $row($d); @endphp
                <tr data-row="{{ $d->id }}" @if ($withDeclarant) data-browse="{{ $d->id }}" @endif
                    @if ($link) @click="window.location = @js($link)" @endif
                    @class(['align-middle', 'cursor-pointer hover:bg-brand-50/40' => $link])>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($photo = $d->photoUrl())
                                <img src="{{ $photo }}" alt="" loading="lazy" class="w-10 h-10 rounded-lg object-cover flex-shrink-0 cursor-zoom-in"
                                     @click.stop="$store.viewer.show(@js($photo))">
                            @else
                                <span class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 {{ $d->type->iconClasses() }}">
                                    <x-lucide :name="$d->category->icon()" class="w-5 h-5" />
                                </span>
                            @endif
                            <div class="min-w-0">
                                @if ($link)
                                    <a href="{{ $link }}" class="font-medium text-gray-800 hover:text-brand-600 block truncate max-w-[16rem]">{{ $d->title }}</a>
                                @else
                                    <span class="font-medium text-gray-800 block truncate max-w-[16rem]">{{ $d->title }}</span>
                                @endif
                                <span class="text-xs text-gray-400 flex items-center gap-1">
                                    {{ $d->categoryLabel() }}
                                    @if ($d->is_official)
                                        · <span class="text-indigo-600 font-medium">Officiel</span>
                                    @endif
                                </span>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 font-mono text-xs text-gray-700 whitespace-nowrap">{{ $d->identifier ?? '—' }}</td>
                    <td class="px-4 py-3 text-gray-600">
                        <span class="block truncate max-w-[12rem]">{{ collect([$d->city, $d->location])->filter()->join(' — ') ?: '—' }}</span>
                    </td>
                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap">{{ $date->isoFormat('D MMM YYYY') }}</td>
                    @if ($withStatus)
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium whitespace-nowrap {{ $d->status->badgeClasses() }}">{{ $d->statusLabel() }}</span>
                        </td>
                    @endif
                    @if ($withDeclarant)
                        <td class="px-4 py-3" data-declarant>
                            @if ($d->user_id === $viewer->id)
                                <span class="text-xs text-gray-400">Votre signalement</span>
                            @else
                                <span class="block font-medium text-gray-800 truncate max-w-[12rem]">{{ $d->user->name }}</span>
                                @if ($d->user->phone)
                                    <a href="tel:{{ $d->user->phone }}" class="block text-xs text-gray-500 hover:text-brand-600">{{ $d->user->phone }}</a>
                                @endif
                                <a href="mailto:{{ $d->user->email }}" class="block text-xs text-gray-500 hover:text-brand-600 truncate max-w-[12rem]">{{ $d->user->email }}</a>
                            @endif
                        </td>
                    @endif
                    @if ($withFollow)
                        <td class="px-4 py-3 text-xs">
                            @if ($follow)
                                <span class="inline-flex items-center gap-1 font-medium {{ $follow[1] }}"><x-lucide :name="$follow[2]" class="w-3.5 h-3.5" /> {{ $follow[0] }}</span>
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                    @endif
                    <td class="px-2 py-3 text-gray-300">
                        @if ($link) <x-lucide name="chevron-right" class="w-4 h-4" /> @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- Mobile : lignes compactes --}}
<div class="md:hidden bg-white rounded-2xl shadow-lg divide-y divide-gray-100">
    @foreach ($declarations as $d)
        @php ['link' => $link, 'date' => $date, 'follow' => $follow] = $row($d); @endphp
        <div class="p-4 flex items-start gap-3">
            @if ($photo = $d->photoUrl())
                <img src="{{ $photo }}" alt="" loading="lazy" class="w-12 h-12 rounded-lg object-cover flex-shrink-0">
            @else
                <span class="w-12 h-12 rounded-lg flex items-center justify-center flex-shrink-0 {{ $d->type->iconClasses() }}">
                    <x-lucide :name="$d->category->icon()" class="w-5 h-5" />
                </span>
            @endif
            <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-2">
                    @if ($link)
                        <a href="{{ $link }}" class="font-medium text-gray-800 truncate">{{ $d->title }}</a>
                    @else
                        <span class="font-medium text-gray-800 truncate">{{ $d->title }}</span>
                    @endif
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-medium flex-shrink-0 {{ $d->status->badgeClasses() }}">{{ $d->statusLabel() }}</span>
                </div>
                @if ($d->identifier)
                    <p class="font-mono text-xs text-gray-600 mt-0.5 truncate">{{ $d->identifier }}</p>
                @endif
                <p class="text-xs text-gray-400 mt-0.5 truncate">{{ collect([$d->city, $date->isoFormat('D MMM YYYY')])->filter()->join(' • ') }}</p>
                @if ($withDeclarant && $d->user_id !== $viewer->id)
                    <p class="text-xs text-gray-600 mt-1 truncate">{{ $d->user->name }}{{ $d->user->phone ? ' · '.$d->user->phone : '' }}</p>
                @elseif ($follow)
                    <p class="text-xs font-medium mt-1 {{ $follow[1] }}">{{ $follow[0] }}</p>
                @endif
            </div>
        </div>
    @endforeach
</div>
