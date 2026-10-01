{{--
    Admin : restitutions sans confirmation (docs/regles-et-parcours.md, section 14).
    Onglets « Bloquées » (≥ geska.restitution_stale_days jours) et « Toutes en cours ».
    Annuler ou clôturer : une seule fenêtre pour la page, motif obligatoire.
--}}
@php
    $moderateErrors = $errors->getBag('moderate');
    $days = config('geska.restitution_stale_days');
    $reopen = $moderateErrors->any() && old('restitution_id')
        ? ['id' => (int) old('restitution_id'), 'mode' => old('mode', 'cancel'), 'title' => (string) old('restitution_title')]
        : null;
@endphp

<x-space-layout title="Restitutions bloquées" active="restitutions">
    <div x-data="{
             target: @js($reopen ?? ['id' => null, 'mode' => 'cancel', 'title' => '']),
             open: @js((bool) $reopen),
             actions: @js(['cancel' => route('admin.restitutions.cancel', '__ID__'), 'close' => route('admin.restitutions.close', '__ID__')]),
             ask(id, mode, title) { this.target = { id, mode, title }; this.open = true },
         }">
        <p class="text-gray-500 mb-6 max-w-3xl">
            Restitutions que le propriétaire n'a pas encore confirmées (lui seul confirme avoir récupéré son objet). Au-delà de {{ $days }} jours, l'équipe peut
            <strong>annuler</strong> (la perte repart en recherche, l'objet trouvé redevient disponible) ou
            <strong>clôturer</strong> à sa place. Le motif est transmis aux deux parties.
        </p>

        <nav class="flex flex-wrap gap-2 mb-6">
            @foreach (['bloquees' => ['Bloquées ('.$days.' j et plus)', $staleCount], 'toutes' => ['Toutes en cours', $pendingCount]] as $key => [$label, $count])
                @php $isActive = ($key === 'toutes') === $all; @endphp
                <a href="{{ route('admin.restitutions', $key === 'toutes' ? ['onglet' => 'toutes'] : []) }}"
                   @class(['px-4 py-2 rounded-xl text-sm font-medium inline-flex items-center gap-2',
                           'bg-brand-500 text-white' => $isActive, 'bg-white text-gray-600 hover:bg-gray-100 shadow-sm' => ! $isActive])>
                    {{ $label }}
                    <span @class(['min-w-[20px] h-5 px-1.5 rounded-full text-xs font-semibold inline-flex items-center justify-center',
                                  'bg-white/25 text-white' => $isActive, 'bg-gray-100 text-gray-600' => ! $isActive])>{{ $count }}</span>
                </a>
            @endforeach
        </nav>

        <div class="space-y-4">
            @forelse ($restitutions as $restitution)
                @php
                    $lost = $restitution->lostDeclaration;
                    $found = $restitution->foundDeclaration;
                    $age = $restitution->ageInDays();
                    $stale = $age >= $days;
                @endphp
                <article class="bg-white rounded-2xl shadow-lg p-5" data-restitution="{{ $restitution->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <p class="text-sm text-gray-500">
                            Lancée le {{ $restitution->created_at->isoFormat('D MMMM YYYY') }} ·
                            <span @class(['font-semibold', 'text-orange-600' => $stale, 'text-gray-700' => ! $stale])>{{ $age }} {{ $age > 1 ? 'jours' : 'jour' }}</span>
                        </p>
                        @if ($stale)
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-orange-100 text-orange-700 inline-flex items-center gap-1">
                                <x-lucide name="clock-alert" class="w-3.5 h-3.5" /> Bloquée
                            </span>
                        @endif
                    </div>

                    <div class="grid md:grid-cols-2 gap-4">
                        {{-- Seul le propriétaire confirme : c'est lui qu'on attend --}}
                        @foreach ([['Propriétaire (perte)', $lost, true], ['Trouveur (objet trouvé)', $found, false]] as [$role, $declaration, $confirms])
                            <div class="rounded-xl border border-gray-100 p-4 text-sm">
                                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1">{{ $role }}</p>
                                <a href="{{ route('admin.declarations.show', $declaration) }}" class="font-semibold text-gray-800 hover:text-brand-600">{{ $declaration->title }}</a>
                                <p class="text-gray-600 mt-1">{{ $declaration->user->name }} · {{ $declaration->user->phone ?? $declaration->user->email }}</p>
                                @if ($confirms)
                                    <p class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-amber-600">
                                        <x-lucide name="clock" class="w-3.5 h-3.5" /> N'a pas encore confirmé avoir récupéré son objet
                                    </p>
                                @else
                                    <p class="mt-2 text-xs text-gray-400">N'a rien à confirmer</p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if ($stale)
                        <div class="flex flex-col sm:flex-row gap-3 mt-4 pt-4 border-t border-gray-100" data-actions>
                            <button type="button" @click="ask({{ $restitution->id }}, 'close', @js($lost->title))"
                                    class="px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-1.5">
                                <x-lucide name="gavel" class="w-4 h-4" /> Clôturer la restitution
                            </button>
                            <button type="button" @click="ask({{ $restitution->id }}, 'cancel', @js($lost->title))"
                                    class="px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-sm font-medium inline-flex items-center justify-center gap-1.5 hover:bg-gray-50">
                                <x-lucide name="circle-x" class="w-4 h-4" /> Annuler la restitution
                            </button>
                        </div>
                    @else
                        <p class="mt-4 pt-4 border-t border-gray-100 text-xs text-gray-400">
                            Intervention possible dans {{ $days - $age }} {{ $days - $age > 1 ? 'jours' : 'jour' }}, si la remise n'est toujours pas confirmée.
                        </p>
                    @endif
                </article>
            @empty
                <div class="text-center py-16 text-gray-400">
                    <x-lucide name="circle-check" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                    <p>{{ $all ? 'Aucune restitution en cours' : 'Aucune restitution bloquée' }}</p>
                </div>
            @endforelse
        </div>

        <x-pagination :paginator="$restitutions" />

        {{-- Fenêtre « Annuler / Clôturer » : motif transmis aux deux parties --}}
        <div x-show="open" x-transition.opacity style="display: none" @keydown.escape.window="open = false"
             class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="open = false" role="dialog" aria-modal="true">
            <form method="POST" :action="actions[target.mode].replace('__ID__', target.id)" class="bg-white rounded-2xl shadow-2xl max-w-md w-full"
                  @submit.prevent="$el.reportValidity() && $store.confirm.submit($el, {
                      title: target.mode === 'close' ? 'Clôturer cette restitution ?' : 'Annuler cette restitution ?',
                      message: target.mode === 'close'
                          ? 'Elle sera terminée comme si le propriétaire avait confirmé avoir récupéré son objet.'
                          : 'La perte repartira en recherche et l\'objet trouvé redeviendra disponible.',
                      confirmLabel: target.mode === 'close' ? 'Clôturer' : 'Annuler la restitution',
                      danger: target.mode === 'cancel',
                  })">
                @csrf
                <input type="hidden" name="restitution_id" :value="target.id">
                <input type="hidden" name="restitution_title" :value="target.title">
                <input type="hidden" name="mode" :value="target.mode">
                <div class="p-6 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-gray-800" x-text="target.mode === 'close' ? 'Clôturer la restitution' : 'Annuler la restitution'"></h2>
                    <p class="text-sm text-gray-500 mt-0.5">« <span x-text="target.title"></span> »</p>
                </div>
                <div class="p-6">
                    <x-input-label for="reason" value="Motif (transmis aux deux parties) *" />
                    <textarea id="reason" name="reason" rows="4" minlength="10" maxlength="500" required
                              class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 resize-none text-sm"
                              placeholder="Ex : le trouveur ne répond plus depuis trois semaines ; remise confirmée par téléphone...">{{ old('reason') }}</textarea>
                    <x-input-error :messages="$moderateErrors->get('reason')" class="mt-2" />
                </div>
                <div class="px-6 pb-6 flex gap-3">
                    <button type="button" @click="open = false" class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">Retour</button>
                    <button type="submit" class="flex-1 py-2.5 rounded-xl bg-gray-800 text-white font-semibold hover:bg-gray-900" x-text="target.mode === 'close' ? 'Clôturer' : 'Annuler la restitution'"></button>
                </div>
            </form>
        </div>
    </div>
</x-space-layout>
