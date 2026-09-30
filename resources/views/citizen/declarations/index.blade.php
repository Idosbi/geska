{{-- Objets perdus / Objets trouvés / C'est à moi : cartes, 3 par ligne (2 tablette, 1 mobile) --}}
<x-space-layout :title="$texts['title']" :active="$type->value">
    <div class="flex items-center justify-between mb-6 flex-wrap gap-4">
        <p class="text-gray-500">{{ $texts['intro'] }}</p>
        <a href="{{ route('citizen.declare', ['type' => $type->value]) }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-medium text-sm hover:shadow-lg hover:shadow-brand-500/30 transition">
            <x-lucide name="plus" class="w-4 h-4" /> Nouvelle déclaration
        </a>
    </div>

    {{-- Objet retrouvé sans fiche C'est à moi : proposer de l'y enregistrer (section 5) --}}
    @if ($suggestRecord)
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center gap-3 p-4 rounded-xl bg-green-50 border border-green-100 text-sm text-green-800">
            <x-lucide name="party-popper" class="w-5 h-5 flex-shrink-0 text-green-600" />
            <p class="flex-1">
                Content que vous ayez retrouvé « {{ $suggestRecord->title }} » ! Enregistrez-le dans C'est à moi : il sera reconnu
                si quelqu'un vérifie son numéro, et vous pourrez le redéclarer perdu en un clic.
            </p>
            <a href="{{ route('citizen.declare', ['type' => 'mine', 'from_lost' => $suggestRecord->id]) }}"
               class="px-4 py-2 rounded-lg bg-gradient-to-br from-brand-500 to-brand-600 text-white text-xs font-semibold text-center whitespace-nowrap">
                Enregistrer dans C'est à moi
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($declarations as $declaration)
            <x-declaration-card :declaration="$declaration" />
        @empty
            <div class="col-span-full text-center py-16 text-gray-400">
                <x-lucide name="inbox" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                <p>{{ $texts['empty'] }}</p>
                <a href="{{ route('citizen.declare', ['type' => $type->value]) }}" class="text-brand-600 font-medium mt-2 hover:underline inline-block">
                    Faire une déclaration
                </a>
            </div>
        @endforelse
    </div>
</x-space-layout>
