{{-- Historique : toutes mes déclarations, du plus récent au plus ancien (liste, pas de cartes) --}}
@use('App\Enums\DeclarationStatus')
@use('App\Enums\DeclarationType')

@php
    // Ce que dit chaque ligne selon le type de déclaration
    $actions = [
        'lost' => ['label' => 'Déclaré perdu', 'icon' => 'search', 'color' => 'text-red-500'],
        'found' => ['label' => 'Déclaré trouvé', 'icon' => 'package-check', 'color' => 'text-green-500'],
        'mine' => ['label' => 'Enregistré comme vôtre', 'icon' => 'badge-check', 'color' => 'text-blue-500'],
    ];
@endphp

<x-space-layout title="Historique" active="history">
    <p class="text-gray-500 mb-6">Journal chronologique de vos déclarations et de leur évolution.</p>

    <div class="space-y-3">
        @forelse ($declarations as $declaration)
            @php
                $action = $actions[$declaration->type->value];
                $place = collect([$declaration->city, $declaration->location])->filter()->join(' — ');
            @endphp
            <div class="bg-white border border-gray-100 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center gap-3" data-history="{{ $declaration->id }}">
                <div class="flex items-center gap-4 min-w-0 flex-1">
                    <div class="w-10 h-10 rounded-lg bg-gray-50 flex items-center justify-center flex-shrink-0">
                        <x-lucide :name="$action['icon']" :class="'w-5 h-5 '.$action['color']" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-semibold text-gray-800 truncate">{{ $declaration->title }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium {{ $declaration->status->badgeClasses() }}">{{ $declaration->statusLabel() }}</span>
                        </div>
                        <p class="text-sm text-gray-500 mt-0.5">{{ $action['label'] }}{{ $place ? ' • '.$place : '' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 flex-shrink-0">
                    {{-- Perte marquée retrouvée par erreur : la remettre en recherche --}}
                    @if ($declaration->type === DeclarationType::Lost && $declaration->status === DeclarationStatus::Found)
                        <form method="POST" action="{{ route('citizen.declarations.reopen', $declaration) }}"
                              @submit.prevent="$store.confirm.submit($el, {
                                  title: 'Remettre cet objet en recherche ?',
                                  message: 'Il reviendra dans la liste des objets perdus et sera de nouveau signalé comme recherché. Sa fiche C\'est à moi éventuelle repassera en « Perdu ».',
                                  subject: @js($declaration->confirmSubject()),
                                  confirmLabel: 'Remettre en recherche',
                              })">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1 text-xs font-medium text-gray-500 hover:text-red-600" title="En cas d'erreur">
                                <x-lucide name="rotate-ccw" class="w-3.5 h-3.5" /> Remettre en recherche
                            </button>
                        </form>
                    @endif
                    <span class="text-xs text-gray-400">{{ $declaration->created_at->isoFormat('D MMM YYYY') }}</span>
                </div>
            </div>
        @empty
            <div class="text-center py-16 text-gray-400">
                <x-lucide name="history" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                <p>Aucun historique pour le moment</p>
                <a href="{{ route('citizen.declare') }}" class="text-brand-600 font-medium mt-2 hover:underline inline-block">Faire une déclaration</a>
            </div>
        @endforelse
    </div>
</x-space-layout>
