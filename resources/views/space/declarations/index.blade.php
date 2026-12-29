{{--
    Objets perdus / C'est à moi / Objets trouvés / Objets restitués : cartes, 3 par ligne (2 tablette, 1 mobile).
    Objets perdus : les pertes en cours ; en bas, repliées, les pertes clôturées qui ne sont
    pas revenues dans C'est à moi (pièce d'identité, objet restitué sans photo ou numéro).
--}}
@use('App\Enums\Category')
<x-space-layout :title="$texts['title']" :active="$list">
    <div class="flex items-center justify-between mb-6 flex-wrap gap-4">
        <p class="text-gray-500">{{ $texts['intro'] }}</p>
        <a href="{{ space_route('declare', ['type' => $type->value]) }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-medium text-sm hover:shadow-lg hover:shadow-brand-500/30 transition">
            <x-lucide name="plus" class="w-4 h-4" /> Nouvelle déclaration
        </a>
    </div>

    {{-- C'est à moi : objets qu'on me cède, à accepter (section 5 bis) --}}
    @foreach ($incomingTransfers as $transfer)
        <a href="{{ route('citizen.transfers.show', $transfer) }}" data-incoming-transfer="{{ $transfer->id }}"
           class="mb-4 flex items-center gap-3 p-4 rounded-xl bg-indigo-50 border border-indigo-100 text-sm text-indigo-900 hover:bg-indigo-100">
            <x-lucide name="arrow-right-left" class="w-5 h-5 flex-shrink-0 text-indigo-600" />
            <span class="flex-1"><strong>{{ $transfer->from_name }}</strong> vous cède « {{ $transfer->declaration->title }} » : vérifiez le numéro, puis acceptez ou refusez.</span>
            <x-lucide name="chevron-right" class="w-4 h-4 flex-shrink-0" />
        </a>
    @endforeach

    @if ($asTable)
        {{-- Autorité : tableau filtrable, 25 lignes par page --}}
        <x-browse-filters :action="space_route($list)" :filters="$filters" identifiers :types="false" sortable class="mb-6" />
        @if ($declarations->isEmpty())
            <div class="text-center py-16 text-gray-400">
                <x-lucide name="inbox" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                <p>{{ array_filter($filters) ? 'Aucun objet ne correspond à votre recherche.' : $texts['empty'] }}</p>
            </div>
        @else
            <p class="text-sm text-gray-500 mb-3" data-total="{{ $declarations->total() }}">{{ $declarations->total() }} {{ $declarations->total() > 1 ? 'objets' : 'objet' }}</p>
            <x-declarations-table :declarations="$declarations" />
        @endif
    @else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($declarations as $declaration)
            <x-declaration-card :declaration="$declaration" />
        @empty
            <div class="col-span-full text-center py-16 text-gray-400">
                <x-lucide name="inbox" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                <p>{{ $texts['empty'] }}</p>
                @if ($list !== 'returned')
                    <a href="{{ space_route('declare', ['type' => $type->value]) }}" class="text-brand-600 font-medium mt-2 hover:underline inline-block">
                        Faire une déclaration
                    </a>
                @endif
            </div>
        @endforelse
    </div>
    @endif

    <x-pagination :paginator="$declarations" />

    @if ($closed->isNotEmpty())
        <details class="group mt-10" data-closed="{{ $closed->count() }}">
            <summary class="cursor-pointer list-none inline-flex items-center gap-2 text-sm font-semibold text-gray-600 hover:text-gray-800">
                <x-lucide name="chevron-right" class="w-4 h-4 transition-transform group-open:rotate-90" />
                Pertes clôturées ({{ $closed->count() }})
            </summary>
            <p class="text-sm text-gray-500 mt-2 mb-6">
                Objets retrouvés ou restitués qui ne sont pas dans C'est à moi : pièces d'identité, ou objets à compléter (photo, numéro) pour les y enregistrer.
            </p>
            @if ($asTable)
                <x-declarations-table :declarations="$closed" />
            @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($closed as $declaration)
                    <div class="flex flex-col gap-2">
                        <x-declaration-card :declaration="$declaration" />
                        {{-- Téléphone / ordinateur d'un citoyen : peut encore rejoindre C'est à moi (pas un objet cédé depuis) --}}
                        @if (auth()->user()->isCitizen() && $declaration->category !== Category::IdDocument && ! $declaration->mine_declaration_id)
                            <a href="{{ route('citizen.declare', ['type' => 'mine', 'from_lost' => $declaration->id]) }}" data-register-mine
                               class="text-center py-2.5 rounded-xl border border-brand-200 bg-brand-50 text-brand-700 text-sm font-semibold hover:bg-brand-100">
                                Enregistrer dans C'est à moi
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
            @endif
        </details>
    @endif

    {{-- C'est à moi : objets que j'ai cédés, en lecture seule ; jamais le nom de l'acquéreur (section 5 bis) --}}
    @if ($givenTransfers->isNotEmpty())
        <details class="group mt-10" data-given="{{ $givenTransfers->count() }}">
            <summary class="cursor-pointer list-none inline-flex items-center gap-2 text-sm font-semibold text-gray-600 hover:text-gray-800">
                <x-lucide name="chevron-right" class="w-4 h-4 transition-transform group-open:rotate-90" />
                Objets cédés ({{ $givenTransfers->count() }})
            </summary>
            <p class="text-sm text-gray-500 mt-2 mb-4">Objets que vous avez vendus ou donnés : ils sont au nom de leur nouveau détenteur. Gardez cette trace en cas de litige.</p>
            <ul class="bg-white rounded-2xl shadow-lg divide-y divide-gray-100">
                @foreach ($givenTransfers as $transfer)
                    <li class="px-5 py-4 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-4 text-sm" data-given-transfer="{{ $transfer->id }}">
                        <span class="font-semibold text-gray-800 flex-1">{{ $transfer->declaration->title }}</span>
                        <span class="text-gray-500">{{ $transfer->declaration->identifierLabel() }} <span class="font-mono font-bold text-gray-700">{{ $transfer->declaration->identifier }}</span></span>
                        <span class="text-gray-400">Cédé le {{ $transfer->responded_at->isoFormat('D MMMM YYYY') }}</span>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
</x-space-layout>
