{{--
    Petit graphique à colonnes d'une série quotidienne (une seule teinte : pas de
    légende, le titre dit ce qui est tracé). Colonnes fines à bout arrondi, 2 px
    d'écart, ligne de base et graduation max discrètes ; infobulle au survol ;
    tableau des données dépliable (accessibilité).

    <x-admin.column-chart title="Nouvelles déclarations" :points="$series['points']" />
--}}
@props(['title', 'points'])

@php
    $max = max([1, ...array_column($points, 'value')]);
    $total = array_sum(array_column($points, 'value'));
    // Graduation ronde au-dessus du maximum
    $tick = $max <= 5 ? $max : (int) (ceil($max / 5) * 5);
@endphp

<figure {{ $attributes->class(['bg-white rounded-2xl shadow-lg p-5 viz']) }} x-data="{ tip: null }" data-chart="{{ \Illuminate\Support\Str::slug($title) }}">
    <figcaption class="flex items-baseline justify-between gap-2 mb-4">
        <span class="text-sm font-semibold text-gray-700">{{ $title }}</span>
        <span class="text-xs text-gray-500"><span class="text-lg font-semibold text-gray-900" data-total>{{ number_format($total, 0, ',', ' ') }}</span> sur {{ count($points) }} jours</span>
    </figcaption>

    <div class="relative">
        {{-- Graduation maximale (ligne fine) et ligne de base --}}
        <div class="absolute inset-x-0 top-0 border-t border-gray-100"></div>
        <span class="absolute -top-2 right-0 text-[10px] text-gray-400 bg-white pl-1">{{ $tick }}</span>

        <div class="flex items-end gap-[2px] h-28 border-b border-gray-200" role="img"
             aria-label="{{ $title }} : {{ $total }} sur {{ count($points) }} jours">
            @foreach ($points as $point)
                @php $height = $point['value'] ? max(4, round($point['value'] / $tick * 100)) : 0; @endphp
                {{-- Zone de survol plus large que la colonne --}}
                <div class="flex-1 h-full flex items-end justify-center cursor-default"
                     @mouseenter="tip = { i: {{ $loop->index }}, label: @js($point['date']->isoFormat('ddd D MMM')), value: {{ $point['value'] }} }"
                     @mouseleave="tip = null">
                    <div class="w-full max-w-[24px] rounded-t-[4px] transition-opacity"
                         :class="tip && tip.i !== {{ $loop->index }} ? 'opacity-50' : ''"
                         style="height: {{ $height }}%; background: var(--series-1)"></div>
                </div>
            @endforeach
        </div>

        {{-- Infobulle --}}
        <div x-show="tip" x-cloak class="absolute -top-9 left-1/2 -translate-x-1/2 px-2.5 py-1 rounded-lg bg-gray-900 text-white text-xs whitespace-nowrap pointer-events-none">
            <span x-text="tip ? tip.label : ''"></span> · <strong x-text="tip ? tip.value : ''"></strong>
        </div>
    </div>

    <div class="flex justify-between mt-1.5 text-[10px] text-gray-400">
        <span>{{ $points[0]['date']->isoFormat('D MMM') }}</span>
        <span>{{ end($points)['date']->isoFormat('D MMM') }}</span>
    </div>

    <details class="mt-3 text-xs">
        <summary class="cursor-pointer text-gray-500 hover:text-gray-700">Voir les données</summary>
        <table class="mt-2 w-full">
            <thead class="text-gray-400 text-left"><tr><th class="py-1 font-medium">Jour</th><th class="py-1 font-medium text-right">Nombre</th></tr></thead>
            <tbody class="divide-y divide-gray-50 text-gray-600">
                @foreach (array_reverse($points) as $point)
                    <tr><td class="py-1">{{ $point['date']->isoFormat('dddd D MMMM') }}</td><td class="py-1 text-right tabular-nums">{{ $point['value'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </details>
</figure>
