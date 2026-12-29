{{--
    Admin : une déclaration en détail (docs/regles-et-parcours.md, section 14) —
    informations, déclarant, restitution, historique ; corriger ou supprimer (motif).
--}}
@use('App\Enums\DeclarationStatus')
@use('App\Enums\DeclarationType')

@php
    $d = $declaration;
    $photo = $d->photoUrl();
    $restitution = $d->restitution();
    $deleteErrors = $errors->getBag('delete');
    $locked = $d->status === DeclarationStatus::InProgress;
@endphp

<x-space-layout :title="$d->title" active="declarations">
    <div x-data="{ deleteOpen: @js($deleteErrors->any()) }" class="max-w-6xl">
        <a href="{{ url()->previous() !== url()->current() && str_contains(url()->previous(), '/admin/declarations') ? url()->previous() : route('admin.declarations') }}"
           class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-6">
            <x-lucide name="chevron-left" class="w-4 h-4" /> Déclarations
        </a>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <section class="lg:col-span-2 bg-white rounded-2xl shadow-lg overflow-hidden">
                @if ($photo)
                    <button type="button" @click="$store.viewer.show(@js($photo))" class="block w-full bg-gray-50 border-b border-gray-100 cursor-zoom-in" title="Agrandir la photo">
                        <img src="{{ $photo }}" alt="{{ $d->title }}" class="w-full h-64 object-contain">
                    </button>
                @endif
                <div class="p-6">
                    <div class="flex items-start justify-between gap-4 mb-4">
                        <div class="min-w-0">
                            <h2 class="text-2xl font-bold text-gray-800">{{ $d->title }}</h2>
                            <p class="text-sm text-gray-400 mt-1">{{ $d->type->label() }} · {{ $d->categoryLabel() }} · n° {{ $d->id }}</p>
                        </div>
                        <div class="flex flex-col items-end gap-2 flex-shrink-0">
                            <span class="px-3 py-1 rounded-full text-xs font-medium {{ $d->status->badgeClasses() }}">{{ $d->statusLabel() }}</span>
                            @if ($d->is_official)
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-700">Officiel</span>
                            @endif
                        </div>
                    </div>

                    <dl class="divide-y divide-gray-100 text-sm">
                        @foreach (array_filter([
                            'Marque' => $d->brand,
                            'Modèle' => $d->model,
                            $d->identifierLabel() => $d->identifier,
                            'Ville' => $d->city,
                            'Lieu' => $d->location,
                            'Date' => $d->event_date?->isoFormat('D MMMM YYYY'),
                            'Déclaré le' => $d->created_at->isoFormat('D MMMM YYYY [à] HH[h]mm'),
                            'Modifié le' => $d->updated_at->ne($d->created_at) ? $d->updated_at->isoFormat('D MMMM YYYY [à] HH[h]mm') : null,
                        ]) as $label => $value)
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-gray-500">{{ $label }}</dt>
                                <dd @class(['text-gray-800 text-right', 'font-mono font-semibold' => $value === $d->identifier, 'font-medium' => $value !== $d->identifier])>{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    @if ($d->description)
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mt-5 mb-1.5">Description</p>
                        <p class="text-sm text-gray-600 whitespace-pre-line">{{ $d->description }}</p>
                    @endif

                    {{-- Actions : corriger, supprimer (motif) --}}
                    <div class="mt-6 pt-5 border-t border-gray-100 flex flex-col sm:flex-row gap-3" data-actions>
                        <a href="{{ route('admin.declarations.edit', $d) }}" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-1.5">
                            <x-lucide name="pencil" class="w-4 h-4" /> Modifier
                        </a>
                        @if ($locked)
                            <span class="w-full sm:w-auto sm:ml-auto px-4 py-2.5 rounded-xl text-gray-400 text-sm text-center" title="Restitution en cours">Suppression impossible pendant la restitution</span>
                        @else
                            <button type="button" @click="deleteOpen = true" class="w-full sm:w-auto sm:ml-auto px-4 py-2.5 rounded-xl text-gray-500 text-sm font-medium inline-flex items-center justify-center gap-1.5 hover:bg-red-50 hover:text-red-600">
                                <x-lucide name="trash-2" class="w-4 h-4" /> Supprimer
                            </button>
                        @endif
                    </div>
                </div>
            </section>

            <div class="space-y-6">
                <x-declarant-contact :declaration="$d" class="bg-white shadow-lg rounded-2xl p-5" />

                {{-- Fiche C'est à moi : historique de possession, noms compris (section 5 bis) --}}
                @if ($transfers->isNotEmpty())
                    <section class="bg-white rounded-2xl shadow-lg p-5 text-sm" data-ownership-chain>
                        <p class="font-semibold text-gray-800 flex items-center gap-2 mb-3"><x-lucide name="arrow-right-left" class="w-4 h-4 text-indigo-600" /> Historique de possession</p>
                        <ol class="space-y-3">
                            @foreach ($transfers as $transfer)
                                <li class="border-l-2 border-indigo-100 pl-3">
                                    <p class="text-gray-800">{{ $transfer->from_name }} → {{ $transfer->to_name }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ $transfer->isExpired() ? 'Expirée' : $transfer->status->label() }}
                                        · proposée le {{ $transfer->created_at->isoFormat('D MMM YYYY') }}
                                        @if ($transfer->responded_at) · réponse le {{ $transfer->responded_at->isoFormat('D MMM YYYY') }} @endif
                                    </p>
                                    @if ($transfer->previous_photo_path)
                                        <a href="{{ Storage::disk('public')->url($transfer->previous_photo_path) }}" target="_blank" class="text-xs text-brand-600 hover:underline">Preuve de l'ancien propriétaire</a>
                                    @endif
                                    @if ($transfer->previous_description)
                                        <p class="text-xs text-gray-500 mt-1">Ancienne description : {{ $transfer->previous_description }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                @if ($d->mineDeclaration)
                    <a href="{{ route('admin.declarations.show', $d->mineDeclaration) }}" class="flex items-center gap-2 px-4 py-3 rounded-xl bg-blue-50 border border-blue-100 text-blue-700 text-sm font-medium hover:bg-blue-100">
                        <x-lucide name="badge-check" class="w-4 h-4" /> Fiche C'est à moi liée
                    </a>
                @endif
                @if ($activeLoss)
                    <a href="{{ route('admin.declarations.show', $activeLoss) }}" class="flex items-center gap-2 px-4 py-3 rounded-xl bg-red-50 border border-red-100 text-red-700 text-sm font-medium hover:bg-red-100">
                        <x-lucide name="search-x" class="w-4 h-4" /> Dernière perte déclarée
                    </a>
                @endif

                @if ($restitution)
                    @php $other = $restitution->otherSide($d); @endphp
                    <section class="bg-white rounded-2xl shadow-lg p-5 text-sm space-y-2" data-restitution>
                        <p class="font-semibold text-gray-800 flex items-center gap-2"><x-lucide name="handshake" class="w-4 h-4 text-brand-600" /> Restitution {{ $restitution->isCompleted() ? 'terminée' : 'en cours' }}</p>
                        <p class="text-gray-600">Lancée le {{ $restitution->created_at->isoFormat('D MMMM YYYY') }}</p>
                        {{-- Seul le propriétaire confirme (une restitution clôturée par l'équipe n'a pas sa confirmation) --}}
                        <p class="text-gray-600">Propriétaire : {{ $restitution->lost_confirmed_at ? 'a confirmé avoir récupéré son objet le '.$restitution->lost_confirmed_at->isoFormat('D MMM') : 'pas encore confirmé' }}</p>
                        <a href="{{ route('admin.declarations.show', $other) }}" class="inline-flex items-center gap-1 text-brand-600 hover:underline">
                            {{ $d->type === DeclarationType::Lost ? 'Objet trouvé' : 'Perte' }} : {{ $other->title }} — {{ $other->user->name }}
                        </a>
                    </section>
                @endif

                <section class="bg-white rounded-2xl shadow-lg p-5">
                    <h3 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-4">Historique</h3>
                    @if ($history->isEmpty())
                        <p class="text-sm text-gray-400">Aucun événement</p>
                    @else
                        <ol class="relative border-l border-gray-200 ml-3 space-y-4" data-history>
                            @foreach ($history as $event)
                                <li class="ml-5">
                                    <span class="absolute -left-3 w-6 h-6 rounded-full bg-brand-50 text-brand-600 flex items-center justify-center ring-4 ring-white">
                                        <x-lucide :name="$event->type->icon()" class="w-3.5 h-3.5" />
                                    </span>
                                    <p class="text-sm text-gray-700">{{ $event->label(auth()->user()) }}</p>
                                    <p class="text-xs text-gray-400">{{ $event->created_at->isoFormat('D MMM YYYY [à] HH[h]mm') }}</p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>
        </div>

        {{-- Fenêtre « Supprimer » : motif transmis au déclarant --}}
        @unless ($locked)
            <div x-show="deleteOpen" x-transition.opacity style="display: none" @keydown.escape.window="deleteOpen = false"
                 class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="deleteOpen = false" role="dialog" aria-modal="true">
                <form method="POST" action="{{ route('admin.declarations.destroy', $d) }}" class="bg-white rounded-2xl shadow-2xl max-w-md w-full"
                      @submit.prevent="$el.reportValidity() && $store.confirm.submit($el, {
                          title: 'Supprimer cette déclaration ?',
                          message: @js('Elle disparaîtra de GesKa et le motif sera transmis au déclarant. Vous pourrez la restaurer depuis la corbeille pendant '.config('geska.trash_days').' jours.'),
                          subject: @js($d->confirmSubject()),
                          confirmLabel: 'Supprimer',
                          danger: true,
                      })">
                    @csrf
                    @method('DELETE')
                    <div class="p-6 border-b border-gray-100">
                        <h2 class="text-lg font-bold text-gray-800">Supprimer la déclaration</h2>
                        <p class="text-sm text-gray-500 mt-0.5">« {{ $d->title }} » de {{ $d->user->name }}</p>
                    </div>
                    <div class="p-6">
                        <x-input-label for="reason" value="Motif (transmis au déclarant) *" />
                        <textarea id="reason" name="reason" rows="4" minlength="10" maxlength="500" required
                                  class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 resize-none text-sm"
                                  placeholder="Ex : déclaration en double, contenu inapproprié...">{{ old('reason') }}</textarea>
                        <x-input-error :messages="$deleteErrors->get('reason')" class="mt-2" />
                    </div>
                    <div class="px-6 pb-6 flex gap-3">
                        <button type="button" @click="deleteOpen = false" class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">Annuler</button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-red-600 text-white font-semibold hover:bg-red-700">Supprimer</button>
                    </div>
                </form>
            </div>
        @endunless
    </div>
</x-space-layout>
