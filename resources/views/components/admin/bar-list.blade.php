{{--
    Barres horizontales d'une seule série (valeur au bout de chaque barre, pas de
    légende : le titre dit ce qui est tracé). Barres fines à bout arrondi, piste
    discrète ; infobulle au survol (part du total).

    <x-admin.bar-list title="Par ville" :rows="$byCity" />
--}}
@props(['title', 'rows', 'empty' => 'Aucune donnée pour le moment'])

@php
    $values = array_column($rows, 'value');
    $max = max([1, ...$values]);
    $total = array_sum($values);
@endphp

<figure {{ $attributes->class(['bg-white rounded-2xl shadow-lg p-5 viz']) }} data-chart="{{ \Illuminate\Support\Str::slug($title) }}">
    <figcaption class="text-sm font-semibold text-gray-700 mb-4">{{ $title }}</figcaption>

    @if ($total === 0)
        <p class="text-sm text-gray-400 py-6 text-center">{{ $empty }}</p>
    @else
        <ul class="space-y-2.5">
            @foreach ($rows as $row)
                @php $share = round($row['value'] / $total * 100); @endphp
                <li class="grid grid-cols-[7.5rem_1fr_2.5rem] items-center gap-3 text-sm group" title="{{ $row['label'] }} : {{ $row['value'] }} ({{ $share }} %)">
                    <span class="text-gray-600 truncate">{{ $row['label'] }}</span>
                    <span class="h-3 flex items-center">
                        <span class="h-3 rounded-r-[4px] group-hover:opacity-80 transition-opacity"
                              style="width: {{ $row['value'] ? max(2, $row['value'] / $max * 100) : 0 }}%; background: var(--series-1)"></span>
                    </span>
                    <span class="text-right tabular-nums text-gray-800 font-medium">{{ $row['value'] }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</figure>
