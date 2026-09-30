{{--
    Demandes de suppression de compte (docs/regles-et-parcours.md, sections 11 et 14) :
    valider (compte et déclarations supprimés) ou refuser avec un motif.
    Une seule fenêtre « Refuser » pour toute la page.
--}}
@php
    $refuseErrors = $errors->getBag('refuse');
    $reopen = $refuseErrors->any() && old('user_id') ? ['id' => (int) old('user_id'), 'name' => (string) old('user_name')] : null;
@endphp

<x-space-layout title="Suppressions de compte" active="deletions">
    <div x-data="{
             target: @js($reopen ?? ['id' => null, 'name' => '']),
             open: @js((bool) $reopen),
             action: @js(route('admin.deletions.refuse', '__ID__')),
         }">
        <p class="text-gray-500 mb-6">Demandes envoyées par les citoyens depuis « Supprimer mon compte », les plus anciennes d'abord.</p>

        <div class="space-y-4">
            @forelse ($users as $user)
                @php $userBlockers = $blockers[$user->id]; @endphp
                <article class="bg-white rounded-2xl shadow-lg p-6 flex flex-col lg:flex-row lg:items-center gap-4" data-deletion="{{ $user->id }}">
                    <x-avatar :user="$user" class="w-12 h-12 text-sm flex-shrink-0" />
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-800">{{ $user->name }}</p>
                        <p class="text-sm text-gray-500 break-all">{{ $user->email }}{{ $user->phone ? ' · '.$user->phone : '' }}</p>
                        <p class="text-xs text-gray-400 mt-1">
                            Demande du {{ $user->deletion_requested_at->isoFormat('D MMMM YYYY') }} ·
                            {{ $user->declarations_count }} {{ $user->declarations_count > 1 ? 'déclarations' : 'déclaration' }} ·
                            membre depuis {{ $user->created_at->isoFormat('MMMM YYYY') }}
                        </p>
                        @foreach ($userBlockers as $blocker)
                            <p class="text-xs text-amber-700 mt-2 flex items-start gap-1.5">
                                <x-lucide name="triangle-alert" class="w-3.5 h-3.5 mt-px flex-shrink-0" /> {{ $blocker }}
                            </p>
                        @endforeach
                    </div>
                    <div class="flex flex-col sm:flex-row gap-2 flex-shrink-0">
                        <button type="button" @click="target = { id: {{ $user->id }}, name: @js($user->name) }; open = true"
                                class="px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-sm font-medium hover:bg-gray-50">
                            Refuser
                        </button>
                        @if ($userBlockers)
                            <span class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-400 text-sm font-semibold text-center cursor-not-allowed" title="{{ $userBlockers[0] }}">Valider</span>
                        @else
                            <form method="POST" action="{{ route('admin.deletions.approve', $user) }}"
                                  @submit.prevent="$store.confirm.submit($el, {
                                      title: 'Supprimer définitivement ce compte ?',
                                      message: @js('Le compte de '.$user->name.' et ses '.$user->declarations_count.' déclarations seront supprimés. Cette action est irréversible.'),
                                      confirmLabel: 'Supprimer le compte',
                                      danger: true,
                                  })">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-red-600 text-white text-sm font-semibold hover:bg-red-700">Valider la suppression</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="text-center py-16 text-gray-400">
                    <x-lucide name="circle-check" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                    <p>Aucune demande en attente</p>
                </div>
            @endforelse
        </div>

        {{-- Fenêtre « Refuser » : le motif est transmis au citoyen --}}
        <div x-show="open" x-transition.opacity style="display: none" @keydown.escape.window="open = false"
             class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="open = false" role="dialog" aria-modal="true">
            <form method="POST" :action="action.replace('__ID__', target.id)" class="bg-white rounded-2xl shadow-2xl max-w-md w-full">
                @csrf
                <input type="hidden" name="user_id" :value="target.id">
                <input type="hidden" name="user_name" :value="target.name">
                <div class="p-6 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-gray-800">Refuser la demande</h2>
                    <p class="text-sm text-gray-500 mt-0.5">de <span x-text="target.name"></span></p>
                </div>
                <div class="p-6">
                    <x-input-label for="reason" value="Motif (transmis au citoyen) *" />
                    <textarea id="reason" name="reason" rows="4" minlength="10" maxlength="500" required
                              class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 resize-none text-sm">{{ old('reason') }}</textarea>
                    <x-input-error :messages="$refuseErrors->get('reason')" class="mt-2" />
                </div>
                <div class="px-6 pb-6 flex gap-3">
                    <button type="button" @click="open = false" class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">Annuler</button>
                    <button type="submit" class="flex-1 py-2.5 rounded-xl bg-gray-800 text-white font-semibold hover:bg-gray-900">Refuser</button>
                </div>
            </form>
        </div>
    </div>
</x-space-layout>
