{{--
    Carte d'une déclaration dans les listes de l'espace (docs/regles-et-parcours.md, section 12) :
    photo ou pictogramme + badge de statut, titre, catégorie, lieu et date,
    numéro en gras ; pied : Détails + actions permises par la DeclarationPolicy.
    La fenêtre "Détails" montre la photo en entier (agrandissable).
--}}
@props(['declaration'])

@php
    $d = $declaration;
    $place = collect([$d->city, $d->location])->filter()->join(' — ');
    $date = $d->event_date?->isoFormat('D MMMM YYYY');
    $photo = $d->photoUrl();
    $restitution = $d->restitution();
    $matches = $d->relationLoaded('matches') ? $d->matches : collect();
    $inRestitution = $restitution && ! $restitution->isCompleted();
@endphp

<article x-data="{ details: false, matchesOpen: false, contactOpen: false }" class="bg-white rounded-2xl shadow-lg overflow-hidden flex flex-col" data-declaration="{{ $d->id }}">
    <div class="relative h-40 bg-gray-100 flex items-center justify-center">
        @if ($photo)
            <img src="{{ $photo }}" alt="{{ $d->title }}" class="w-full h-full object-cover">
        @else
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center {{ $d->type->iconClasses() }}">
                <x-lucide :name="$d->category->icon()" class="w-8 h-8" />
            </div>
        @endif
        <span class="absolute top-3 left-3 px-3 py-1 rounded-full text-xs font-medium shadow-sm {{ $d->status->badgeClasses() }}">
            {{ $d->statusLabel() }}
        </span>
        @if ($d->is_official)
            <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-700 inline-flex items-center gap-1">
                <x-lucide name="shield-check" class="w-3.5 h-3.5" /> Officiel
            </span>
        @endif
    </div>

    <div class="p-5 flex-1">
        <h3 class="font-semibold text-gray-800 truncate">{{ $d->title }}</h3>
        <p class="text-xs text-gray-400 mt-0.5 flex items-center gap-1">
            <x-lucide :name="$d->category->icon()" class="w-3.5 h-3.5" /> {{ $d->categoryLabel() }}
        </p>
        @if ($place || $date)
            <p class="text-sm text-gray-500 mt-2 flex items-center gap-1.5">
                <x-lucide name="map-pin" class="w-3.5 h-3.5 flex-shrink-0" />
                <span class="truncate">{{ collect([$place, $date])->filter()->join(' • ') }}</span>
            </p>
        @endif
        @if ($d->identifier)
            <p class="text-xs text-gray-500 mt-1.5 truncate">
                {{ $d->identifierLabel() }} : <span class="font-mono font-semibold text-gray-700">{{ $d->identifier }}</span>
            </p>
        @endif
        {{-- Correspondances possibles d'une perte encore recherchée (section 6) --}}
        @if ($matches->isNotEmpty())
            <button type="button" @click="matchesOpen = true" data-matches="{{ $matches->count() }}"
                    class="mt-3 w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-green-50 border border-green-200 text-green-700 text-xs font-semibold hover:bg-green-100 transition-colors">
                <x-lucide name="sparkles" class="w-4 h-4" />
                {{ $matches->count() }} {{ $matches->count() > 1 ? 'correspondances possibles' : 'correspondance possible' }}
            </button>
        @endif

        {{-- Restitution en cours : chaque partie confirme la remise (section 7) --}}
        @if ($inRestitution)
            @php $iConfirmed = $restitution->confirmedBy($d); $otherConfirmed = $restitution->confirmedBy($restitution->otherSide($d)); @endphp
            <p @class(['text-xs mt-3 flex items-start gap-1', 'text-green-600' => $iConfirmed, 'text-amber-600' => ! $iConfirmed])>
                <x-lucide :name="$iConfirmed ? 'circle-check' : 'clock'" class="w-3.5 h-3.5 mt-px flex-shrink-0" />
                {{ $iConfirmed
                    ? ($otherConfirmed ? 'Confirmé des deux côtés' : "Vous avez confirmé — en attente de l'autre partie")
                    : "Confirmez la remise une fois l'objet rendu en main propre" }}
            </p>
            <button type="button" @click="contactOpen = true" class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-brand-600 hover:underline">
                <x-lucide name="user" class="w-3.5 h-3.5" />
                {{ $d->type === \App\Enums\DeclarationType::Lost ? 'Voir qui a retrouvé cet objet' : 'Voir les coordonnées du propriétaire' }}
            </button>
        @endif

        @if ($d->type === \App\Enums\DeclarationType::Mine && $d->status === \App\Enums\DeclarationStatus::Lost)
            <a href="{{ route('citizen.lost') }}" class="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-red-600 hover:underline">
                <x-lucide name="search" class="w-3.5 h-3.5" /> Voir la déclaration de perte
            </a>
        @endif
    </div>

    <div class="px-5 py-3 border-t border-gray-100 flex items-center gap-2">
        <button type="button" @click="details = true" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium text-gray-600 hover:bg-gray-100 transition-colors">
            <x-lucide name="eye" class="w-4 h-4" /> Détails
        </button>

        <div class="ml-auto flex items-center gap-1">
            @if ($inRestitution && ! $restitution->confirmedBy($d))
                <form method="POST" action="{{ route('citizen.restitutions.confirm', $restitution) }}"
                      @submit.prevent="$store.confirm.submit($el, {
                          title: 'Confirmer la remise de cet objet ?',
                          message: 'Confirmez uniquement si l\'objet a bien été remis en main propre. Dès que les deux parties ont confirmé, la restitution est close définitivement.',
                          subject: @js($d->confirmSubject()),
                          confirmLabel: 'Oui, remis en main propre',
                      })">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-lg bg-gradient-to-br from-brand-500 to-brand-600 text-white text-xs font-semibold inline-flex items-center gap-1.5">
                        <x-lucide name="check-check" class="w-4 h-4" /> Confirmer la remise
                    </button>
                </form>
            @endif

            {{-- Perte recherchée : je l'ai retrouvée moi-même --}}
            @if ($d->type === \App\Enums\DeclarationType::Lost && $d->status === \App\Enums\DeclarationStatus::Searching)
                <form method="POST" action="{{ route('citizen.declarations.mark-found', $d) }}"
                      @submit.prevent="$store.confirm.submit($el, {
                          title: 'Marquer cet objet comme retrouvé ?',
                          message: 'Il quittera la liste des objets perdus (vous le retrouverez dans l\'Historique). S\'il est enregistré dans C\'est à moi, sa fiche redeviendra active.',
                          subject: @js($d->confirmSubject()),
                          confirmLabel: 'Oui, je l\'ai retrouvé',
                      })">
                    @csrf
                    <button type="submit" class="p-2 rounded-lg text-gray-400 hover:bg-green-100 hover:text-green-600 transition-colors" title="Marquer comme retrouvé">
                        <x-lucide name="circle-check" class="w-5 h-5" />
                    </button>
                </form>
            @endif

            {{-- Fiche C'est à moi active : déclarer l'objet perdu, formulaire pré-rempli --}}
            @if ($d->type === \App\Enums\DeclarationType::Mine && $d->status === \App\Enums\DeclarationStatus::Owned)
                <a href="{{ route('citizen.declare', ['type' => 'lost', 'from_mine' => $d->id, 'from' => 'mine']) }}"
                   class="p-2 rounded-lg text-gray-400 hover:bg-red-100 hover:text-red-600 transition-colors" title="Je l'ai perdu">
                    <x-lucide name="search-x" class="w-5 h-5" />
                </a>
            @endif
            @can('delete', $d)
                <form method="POST" action="{{ route('citizen.declarations.destroy', $d) }}" x-data
                      @submit.prevent="$store.confirm.submit($el, {
                          title: 'Supprimer cette déclaration ?',
                          message: 'Elle sera retirée définitivement de GesKa et ne pourra pas être récupérée.',
                          subject: @js($d->confirmSubject()),
                          confirmLabel: 'Supprimer',
                          danger: true,
                      })">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="p-2 rounded-lg text-gray-400 hover:bg-red-100 hover:text-red-600 transition-colors" title="Supprimer">
                        <x-lucide name="trash-2" class="w-5 h-5" />
                    </button>
                </form>
            @endcan
        </div>
    </div>

    {{-- Fenêtre "Correspondances possibles" : aucune coordonnée avant "C'est mon objet" --}}
    @if ($matches->isNotEmpty())
        <template x-teleport="body">
            <div x-show="matchesOpen" x-transition.opacity style="display: none" @keydown.escape.window="matchesOpen = false"
                 class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-gray-900/60" @click.self="matchesOpen = false" role="dialog" aria-modal="true">
                <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
                    <div class="p-6 border-b border-gray-100 flex items-start justify-between gap-4">
                        <div>
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-green-700 bg-green-50 px-2.5 py-1 rounded-full mb-2">
                                <x-lucide name="sparkles" class="w-3.5 h-3.5" /> Correspondance possible
                            </span>
                            <h3 class="text-xl font-bold text-gray-800">Cet objet pourrait être le vôtre</h3>
                            <p class="text-sm text-gray-500 mt-1">Concernant « {{ $d->title }} »</p>
                        </div>
                        <button type="button" @click="matchesOpen = false" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100" aria-label="Fermer">
                            <x-lucide name="x" class="w-5 h-5" />
                        </button>
                    </div>
                    <div class="p-6 space-y-6">
                        @foreach ($matches as $found)
                            <div class="rounded-xl border border-gray-100 p-4">
                                @if ($found->photoUrl())
                                    <img src="{{ $found->photoUrl() }}" alt="" class="w-full h-40 object-contain bg-gray-50 rounded-lg mb-3 cursor-zoom-in" @click="$store.viewer.show(@js($found->photoUrl()))">
                                @endif
                                <p class="font-semibold text-gray-800">{{ $found->title }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $found->categoryLabel() }}</p>
                                @if ($found->description)
                                    <p class="text-sm text-gray-600 mt-2">{{ $found->description }}</p>
                                @endif
                                <p class="text-xs text-gray-500 mt-2">
                                    Trouvé {{ collect([$found->city, $found->location])->filter()->join(' — ') }}{{ $found->event_date ? ' • le '.$found->event_date->isoFormat('D MMMM YYYY') : '' }}
                                </p>
                                @if ($found->is_official)
                                    <span class="inline-flex items-center gap-1 text-xs font-medium text-indigo-700 mt-2">
                                        <x-lucide name="shield-check" class="w-3.5 h-3.5" /> Signalement officiel — {{ $found->user->name }}
                                    </span>
                                @endif

                                <div class="flex flex-col sm:flex-row gap-3 mt-4">
                                    <form method="POST" action="{{ route('citizen.matches.dismiss', [$d, $found]) }}" class="flex-1"
                                          @submit.prevent="$store.confirm.submit($el, {
                                              title: 'Ce n\'est pas votre objet ?',
                                              message: 'Cette correspondance ne vous sera plus proposée.',
                                              confirmLabel: 'Écarter',
                                          })">
                                        @csrf
                                        <button type="submit" class="w-full py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">
                                            Ce n'est pas mon objet
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('citizen.matches.claim', [$d, $found]) }}" class="flex-1"
                                          @submit.prevent="$store.confirm.submit($el, {
                                              title: 'Lancer la restitution de cet objet ?',
                                              message: 'Vous confirmez que l\'objet trouvé est bien le vôtre. Vos coordonnées seront communiquées à la personne qui l\'a trouvé pour organiser la remise.',
                                              subject: @js($d->confirmSubject()),
                                              confirmLabel: 'Lancer la restitution',
                                          })">
                                        @csrf
                                        <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold inline-flex items-center justify-center gap-2">
                                            <x-lucide name="handshake" class="w-4 h-4" /> C'est mon objet
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                        <p class="text-xs text-amber-700 bg-amber-50 border border-amber-100 rounded-xl p-3 flex items-start gap-2">
                            <x-lucide name="shield-alert" class="w-4 h-4 flex-shrink-0" />
                            <span>Par sécurité, la restitution ne sera terminée que lorsque vous l'aurez <strong>chacun confirmée</strong> après la remise en main propre.</span>
                        </p>
                    </div>
                </div>
            </div>
        </template>
    @endif

    {{-- Fenêtre "Coordonnées de l'autre partie" : pendant la restitution uniquement (section 9) --}}
    @if ($inRestitution)
        @php $contact = $restitution->contactFor($d); @endphp
        <template x-teleport="body">
            <div x-show="contactOpen" x-transition.opacity style="display: none" @keydown.escape.window="contactOpen = false"
                 class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-gray-900/60" @click.self="contactOpen = false" role="dialog" aria-modal="true">
                <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full">
                    <div class="p-6 border-b border-gray-100 flex items-center justify-between gap-4">
                        <h3 class="text-lg font-bold text-gray-800">{{ $d->type === \App\Enums\DeclarationType::Lost ? 'A retrouvé cet objet' : 'Propriétaire de l\'objet' }}</h3>
                        <button type="button" @click="contactOpen = false" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100" aria-label="Fermer">
                            <x-lucide name="x" class="w-5 h-5" />
                        </button>
                    </div>
                    <div class="p-6 space-y-3 text-sm">
                        <p class="font-semibold text-gray-800 flex items-center gap-2">
                            <x-lucide :name="$contact['official'] ? 'shield-check' : 'user'" class="w-5 h-5 text-brand-600" /> {{ $contact['name'] }}
                        </p>
                        @if ($contact['phone'])
                            <a href="tel:{{ $contact['phone'] }}" class="flex items-center gap-2 text-gray-600 hover:text-brand-600"><x-lucide name="phone" class="w-4 h-4" /> {{ $contact['phone'] }}</a>
                        @endif
                        <a href="mailto:{{ $contact['email'] }}" class="flex items-center gap-2 text-gray-600 hover:text-brand-600"><x-lucide name="mail" class="w-4 h-4" /> {{ $contact['email'] }}</a>
                    </div>
                </div>
            </div>
        </template>
    @endif

    {{-- Fenêtre "Détails de l'objet" --}}
    <template x-teleport="body">
        <div x-show="details" x-transition.opacity style="display: none" @keydown.escape.window="details = false"
             class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-gray-900/60" @click.self="details = false"
             role="dialog" aria-modal="true">
            <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-100 flex items-center justify-between gap-4">
                    <h3 class="text-lg font-bold text-gray-800">Détails de l'objet</h3>
                    <button type="button" @click="details = false" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600" aria-label="Fermer">
                        <x-lucide name="x" class="w-5 h-5" />
                    </button>
                </div>
                <div class="p-6">
                    @if ($photo)
                        {{-- Photo entière (jamais recadrée) en petit format ; "Agrandir" = plein écran --}}
                        <button type="button" @click="$store.viewer.show(@js($photo))" title="Agrandir la photo"
                                class="relative block w-full mb-5 rounded-xl border border-gray-100 bg-gray-50 overflow-hidden group cursor-zoom-in">
                            <img src="{{ $photo }}" alt="{{ $d->title }}" class="w-full h-40 object-contain mx-auto">
                            <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 text-xs font-medium text-white bg-gray-900/60 px-2 py-1 rounded-lg opacity-80 group-hover:opacity-100">
                                <x-lucide name="maximize-2" class="w-3.5 h-3.5" /> Agrandir
                            </span>
                        </button>
                    @endif

                    <h4 class="text-lg font-bold text-gray-800 mb-3">{{ $d->title }}</h4>
                    <dl class="divide-y divide-gray-100 mb-4 text-sm">
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-gray-500">Catégorie</dt>
                            <dd class="font-medium text-gray-800 text-right">{{ $d->categoryLabel() }}</dd>
                        </div>
                        @if ($d->identifier)
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-gray-500">{{ $d->identifierLabel() }}</dt>
                                <dd class="font-mono font-semibold text-gray-800 text-right">{{ $d->identifier }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-gray-500">Statut</dt>
                            <dd class="font-medium text-gray-800 text-right">{{ $d->statusLabel() }}</dd>
                        </div>
                        @if ($date)
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-gray-500">Date</dt>
                                <dd class="font-medium text-gray-800 text-right">{{ $date }}</dd>
                            </div>
                        @endif
                        @if ($place)
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-gray-500">Lieu</dt>
                                <dd class="font-medium text-gray-800 text-right">{{ $place }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-gray-500">Déclaré le</dt>
                            <dd class="font-medium text-gray-800 text-right">{{ $d->created_at->isoFormat('D MMMM YYYY') }}</dd>
                        </div>
                    </dl>
                    @if ($d->description)
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-1.5">
                            {{ $d->type === \App\Enums\DeclarationType::Mine ? 'Preuve de possession' : 'Description' }}
                        </p>
                        <p class="text-sm text-gray-600 whitespace-pre-line">{{ $d->description }}</p>
                    @endif
                </div>
            </div>
        </div>
    </template>
</article>
