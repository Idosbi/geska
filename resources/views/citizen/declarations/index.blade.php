{{-- Objets perdus / C'est à moi / Objets trouvés / Objets restitués : cartes, 3 par ligne (2 tablette, 1 mobile) --}}
<x-space-layout :title="$texts['title']" :active="$list">
    <div class="flex items-center justify-between mb-6 flex-wrap gap-4">
        <p class="text-gray-500">{{ $texts['intro'] }}</p>
        <a href="{{ route('citizen.declare', ['type' => $type->value]) }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-medium text-sm hover:shadow-lg hover:shadow-brand-500/30 transition">
            <x-lucide name="plus" class="w-4 h-4" /> Nouvelle déclaration
        </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($declarations as $declaration)
            <x-declaration-card :declaration="$declaration" />
        @empty
            <div class="col-span-full text-center py-16 text-gray-400">
                <x-lucide name="inbox" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                <p>{{ $texts['empty'] }}</p>
                @if ($list !== 'returned')
                    <a href="{{ route('citizen.declare', ['type' => $type->value]) }}" class="text-brand-600 font-medium mt-2 hover:underline inline-block">
                        Faire une déclaration
                    </a>
                @endif
            </div>
        @endforelse
    </div>
</x-space-layout>
