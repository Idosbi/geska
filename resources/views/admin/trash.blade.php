{{-- Corbeille : déclarations supprimées par l'équipe, et objets trouvés supprimés par leur déclarant (avec sa raison) ; restaurables pendant geska.trash_days jours --}}
@php $days = config('geska.trash_days'); @endphp

<x-space-layout title="Corbeille" active="trash">
    <p class="text-gray-500 mb-6">
        Déclarations supprimées par l'équipe, et objets trouvés supprimés par leur déclarant, avec la raison qu'il a donnée. Elles ne sont plus visibles sur le site ; vous pouvez les restaurer pendant {{ $days }} jours,
        après quoi elles sont effacées pour de bon, photo comprise.
    </p>

    <div class="space-y-4">
        @forelse ($declarations as $declaration)
            @php $left = max(0, $days - (int) $declaration->deleted_at->diffInDays(now())); @endphp
            <article class="bg-white rounded-2xl shadow-lg p-5 flex flex-col lg:flex-row lg:items-center gap-4" data-trashed="{{ $declaration->id }}">
                <div class="w-12 h-12 rounded-xl bg-gray-100 text-gray-500 flex items-center justify-center flex-shrink-0">
                    <x-lucide name="trash-2" class="w-6 h-6" />
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-gray-800">{{ $declaration->title }} <span class="font-normal text-gray-400">· {{ $declaration->type->label() }}</span></p>
                    <p class="text-sm text-gray-500">
                        {{ $declaration->user->name }} ·
                        @if ($declaration->identifier)
                            {{ $declaration->identifierLabel() }} <span class="font-mono">{{ $declaration->identifier }}</span> ·
                        @endif
                        supprimée le {{ $declaration->deleted_at->isoFormat('D MMMM YYYY') }}
                    </p>
                    <p class="text-sm text-gray-600 mt-1">Motif : {{ $declaration->deletion_reason ?: '—' }}</p>
                    <p class="text-xs mt-1 {{ $left <= 3 ? 'text-red-600 font-medium' : 'text-gray-400' }}">
                        {{ $left > 1 ? "Effacée définitivement dans {$left} jours" : 'Effacée définitivement sous 24 h' }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2 flex-shrink-0">
                    <form method="POST" action="{{ route('admin.trash.restore', $declaration) }}"
                          @submit.prevent="$store.confirm.submit($el, { title: 'Restaurer cette déclaration ?', message: 'Elle redevient visible sur le site et le déclarant est prévenu.', confirmLabel: 'Restaurer', subject: @js($declaration->confirmSubject()) })">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center gap-1.5">
                            <x-lucide name="rotate-ccw" class="w-4 h-4" /> Restaurer
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.trash.destroy', $declaration) }}"
                          @submit.prevent="$store.confirm.submit($el, { title: 'Supprimer définitivement ?', message: 'La déclaration et sa photo seront effacées. Cette action est irréversible.', confirmLabel: 'Supprimer', danger: true, subject: @js($declaration->confirmSubject()) })">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 rounded-xl border border-gray-200 text-gray-600 text-sm font-medium hover:bg-red-50 hover:text-red-600 hover:border-red-200">
                            Supprimer définitivement
                        </button>
                    </form>
                </div>
            </article>
        @empty
            <div class="text-center py-16 text-gray-400">
                <x-lucide name="trash-2" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                <p>La corbeille est vide</p>
            </div>
        @endforelse
    </div>

    <x-pagination :paginator="$declarations" />
</x-space-layout>
