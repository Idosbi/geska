{{--
    Page détails d'un objet (docs/regles-et-parcours.md, section 12) : photo et
    informations, restitution en cours, correspondances, actions permises (chacune
    confirmée avant envoi) et historique de l'objet. Une page par objet plutôt
    qu'une fenêtre par carte : la liste reste légère même avec beaucoup d'objets.
--}}
@use('App\Enums\Category')
@use('App\Enums\DeclarationStatus')
@use('App\Enums\DeclarationType')
@use('App\Support\Space')

@php
    $d = $declaration;
    $viewer = auth()->user();
    $place = collect([$d->city, $d->location])->filter()->join(' — ');
    $date = $d->event_date?->isoFormat('D MMMM YYYY');
    $photo = $d->photoUrl();
    $restitution = $d->restitution();
    $inRestitution = $restitution && ! $restitution->isCompleted();

    // Actions possibles
    // Seul le propriétaire de la perte confirme : sa déclaration termine la restitution (section 7)
    $canConfirm = $inRestitution && $d->type === DeclarationType::Lost;
    $canMarkFound = $d->type === DeclarationType::Lost && $d->status === DeclarationStatus::Searching;
    $canLoseAgain = $d->type === DeclarationType::Mine && $d->status === DeclarationStatus::Owned;
    // Cession (section 5 bis) : objet en main, une seule cession en attente à la fois
    $canTransfer = $canLoseAgain && $viewer->isCitizen() && ! $openTransfer;
    // Perte d'un objet cédé depuis : la fiche est à son nouveau propriétaire, on n'y mène plus
    $ownRecord = $d->type === DeclarationType::Lost && $d->mineDeclaration?->user_id === $viewer->id ? $d->mineDeclaration : null;
    $canDelete = $viewer->can('delete', $d);
    // Perte close (retrouvée ou restituée) d'un téléphone / ordinateur, pas encore dans C'est à moi
    $canRegisterMine = $viewer->isCitizen() && $d->type === DeclarationType::Lost && ! $d->mine_declaration_id
        && $d->category !== Category::IdDocument
        && in_array($d->status, [DeclarationStatus::Found, DeclarationStatus::Returned], true);

    // "Je l'ai retrouvé" crée la fiche C'est à moi : photo et numéro demandés s'ils manquent
    $createsRecord = $canMarkFound && ! $d->mine_declaration_id && $d->category !== Category::IdDocument;
    $needsIdentifier = $createsRecord && ! $d->identifier;
    $needsPhoto = $createsRecord && ! $d->photo_path;

    // Un objet trouvé correspond : "Je l'ai retrouvé" demande d'abord si c'est la
    // personne qui l'a trouvé qui l'a rendu : si oui, la restitution est terminée
    // tout de suite. Même numéro = forcément le même objet (section 5).
    $recoverViaFinder = $canMarkFound && $matches->isNotEmpty();
    $exactMatch = $recoverViaFinder && $d->identifier ? $matches->firstWhere('identifier', $d->identifier) : null;

    // Formulaire refusé : la fenêtre se rouvre avec les erreurs
    $foundErrors = $errors->getBag('markFound'.$d->id);
    $lostErrors = $errors->getBag('loseAgain'.$d->id);
    $deleteErrors = $errors->getBag('deleteFound');
    $reopenFound = $foundErrors->any();
    $reopenLost = $lostErrors->any();
    // Objet trouvé : la suppression passe par une fenêtre qui demande la raison
    $asksDeletionReason = $canDelete && $d->type === DeclarationType::Found;
    $reopenDelete = $asksDeletionReason && $deleteErrors->any();
    $transferErrors = $errors->getBag('transfer');
    $reopenTransfer = $canTransfer && $transferErrors->any();

    $inputClass = 'block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm';
@endphp

<x-space-layout :title="$d->title" :active="$list">
    <div x-data="{ recoverOpen: false, confirmOpen: false, foundOpen: @js($reopenFound), lostOpen: @js($reopenLost), deleteOpen: @js($reopenDelete), transferOpen: @js($reopenTransfer) }" class="max-w-6xl" data-details="{{ $d->id }}">
        <a href="{{ space_route($list) }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-6">
            <x-lucide name="chevron-left" class="w-4 h-4" /> {{ $listTitle }}
        </a>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                <section class="bg-white rounded-2xl shadow-lg overflow-hidden lg:col-span-2">
                    @if ($photo)
                        {{-- Photo entière (jamais recadrée) ; clic = plein écran --}}
                        <button type="button" @click="$store.viewer.show(@js($photo))" title="Agrandir la photo"
                                class="relative block w-full bg-gray-50 border-b border-gray-100 group cursor-zoom-in">
                            <img src="{{ $photo }}" alt="{{ $d->title }}" class="w-full h-64 object-contain mx-auto">
                            <span class="absolute bottom-3 right-3 inline-flex items-center gap-1 text-xs font-medium text-white bg-gray-900/60 px-2 py-1 rounded-lg opacity-80 group-hover:opacity-100">
                                <x-lucide name="maximize-2" class="w-3.5 h-3.5" /> Agrandir
                            </span>
                        </button>
                    @endif

                    <div class="p-6">
                        <div class="flex items-start justify-between gap-4 mb-4">
                            <div class="min-w-0">
                                <h2 class="text-2xl font-bold text-gray-800">{{ $d->title }}</h2>
                                <p class="text-sm text-gray-400 mt-1 flex items-center gap-1">
                                    <x-lucide :name="$d->category->icon()" class="w-4 h-4" /> {{ Space::typeLabel($d->type) }} · {{ $d->categoryLabel() }}
                                </p>
                            </div>
                            <div class="flex flex-col items-end gap-2 flex-shrink-0">
                                <span class="px-3 py-1 rounded-full text-xs font-medium {{ $d->status->badgeClasses() }}">{{ $d->statusLabel() }}</span>
                                @if ($d->is_official)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-700 inline-flex items-center gap-1">
                                        <x-lucide name="shield-check" class="w-3.5 h-3.5" /> Officiel
                                    </span>
                                @endif
                            </div>
                        </div>

                        <dl class="divide-y divide-gray-100 text-sm">
                            @if ($d->brand)
                                <div class="flex justify-between gap-4 py-2.5">
                                    <dt class="text-gray-500">Marque</dt>
                                    <dd class="font-medium text-gray-800 text-right">{{ $d->brand }}</dd>
                                </div>
                            @endif
                            @if ($d->model)
                                <div class="flex justify-between gap-4 py-2.5">
                                    <dt class="text-gray-500">Modèle</dt>
                                    <dd class="font-medium text-gray-800 text-right">{{ $d->model }}</dd>
                                </div>
                            @endif
                            @if ($d->identifier)
                                <div class="flex justify-between gap-4 py-2.5">
                                    <dt class="text-gray-500">{{ $d->identifierLabel() }}</dt>
                                    <dd class="font-mono font-semibold text-gray-800 text-right">{{ $d->identifier }}</dd>
                                </div>
                            @endif
                            @if ($date)
                                <div class="flex justify-between gap-4 py-2.5">
                                    <dt class="text-gray-500">{{ match (true) {
                                        $d->type === DeclarationType::Found => $viewer->isAuthority() ? 'Saisi ou trouvé le' : 'Trouvé le',
                                        default => $viewer->isAuthority() ? 'Perdu ou volé le' : 'Perdu le',
                                    } }}</dt>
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
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mt-5 mb-1.5">
                                {{ $d->type === DeclarationType::Mine ? 'Preuve de possession' : 'Description' }}
                            </p>
                            <p class="text-sm text-gray-600 whitespace-pre-line">{{ $d->description }}</p>
                        @endif

                        {{-- Vérifications du numéro par d'autres personnes : l'objet circule-t-il ? (section 8) --}}
                        @if ($verifications['last_at'])
                            @php $circulating = $d->type === DeclarationType::Lost && $verifications['week'] > 0; @endphp
                            <div @class(['mt-5 rounded-xl border px-4 py-3 text-sm flex items-start gap-3',
                                         'bg-red-50 border-red-100 text-red-800' => $circulating,
                                         'bg-gray-50 border-gray-100 text-gray-600' => ! $circulating])
                                 data-verifications="{{ $verifications['week'] }}">
                                <x-lucide name="eye" class="w-4 h-4 mt-0.5 flex-shrink-0" />
                                <div>
                                    <p class="font-semibold">
                                        @if ($verifications['week'])
                                            Numéro vérifié {{ $verifications['week'] }} fois ces 7 derniers jours
                                        @else
                                            Aucune vérification ces 7 derniers jours
                                        @endif
                                    </p>
                                    <p class="text-xs mt-0.5 opacity-80">
                                        Dernière vérification le {{ $verifications['last_at']->isoFormat('D MMMM YYYY [à] HH[h]mm') }}{{ $verifications['last_city'] ? ', depuis '.$verifications['last_city'] : '' }}.
                                        @if ($circulating)
                                            Quelqu'un l'a peut-être en main ou se le voit proposer à la vente.
                                        @endif
                                    </p>
                                </div>
                            </div>
                            @if ($circulating)
                                <x-safety-advice class="mt-3" />
                            @endif
                        @endif

                        {{-- Actions permises : en bas des détails, donc avant l'historique sur mobile --}}
                        {{-- Cession proposée, en attente de l'acquéreur : on peut encore l'annuler --}}
                        @if ($openTransfer)
                            <div class="mt-6 rounded-xl bg-indigo-50 border border-indigo-100 p-4 text-sm text-indigo-900 flex flex-col sm:flex-row sm:items-center gap-3" data-open-transfer>
                                <x-lucide name="arrow-right-left" class="w-5 h-5 flex-shrink-0 text-indigo-600" />
                                <p class="flex-1">
                                    Cession proposée à <strong>{{ $openTransfer->recipientShortName() }}</strong> le {{ $openTransfer->created_at->isoFormat('D MMMM') }}.
                                    L'objet passera à son nom dès qu'il aura accepté (au plus tard le {{ $openTransfer->expiresAt()->isoFormat('D MMMM YYYY') }}).
                                </p>
                                <form method="POST" action="{{ route('citizen.transfers.cancel', $openTransfer) }}"
                                      @submit.prevent="$store.confirm.submit($el, { title: 'Annuler la cession ?', message: 'L\'objet reste à vous.', subject: @js($d->confirmSubject()), confirmLabel: 'Annuler la cession' })">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-xl border border-indigo-200 bg-white text-indigo-700 text-sm font-semibold hover:bg-indigo-100">Annuler la cession</button>
                                </form>
                            </div>
                        @endif

                        @if ($canConfirm || $canMarkFound || $canLoseAgain || $canDelete || $canRegisterMine)
                            <div class="mt-6 pt-5 border-t border-gray-100 flex flex-col sm:flex-row sm:flex-wrap gap-3" data-actions>
                                @if ($canConfirm)
                                    {{-- Ouvre la fenêtre de confirmation, où l'on peut laisser un mot à la personne qui l'a trouvé --}}
                                    <button type="button" @click="confirmOpen = true" data-confirm-restitution class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-1.5">
                                        <x-lucide name="check-check" class="w-4 h-4" /> J'ai récupéré mon objet
                                    </button>
                                @endif

                                {{-- Perte recherchée : je l'ai retrouvée (moi-même, ou rendue par la personne qui l'a trouvée) --}}
                                @if ($recoverViaFinder)
                                    <button type="button" @click="recoverOpen = true" data-recover class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-green-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-1.5 hover:bg-green-700">
                                        <x-lucide name="circle-check" class="w-4 h-4" /> Je l'ai retrouvé
                                    </button>
                                @elseif ($canMarkFound)
                                    @if ($needsIdentifier || $needsPhoto)
                                        <button type="button" @click="foundOpen = true" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-green-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-1.5 hover:bg-green-700">
                                            <x-lucide name="circle-check" class="w-4 h-4" /> Je l'ai retrouvé
                                        </button>
                                    @else
                                        <form method="POST" action="{{ space_route('declarations.mark-found', $d) }}"
                                              @submit.prevent="$store.confirm.submit($el, {
                                                  title: 'Vous avez retrouvé cet objet ?',
                                                  message: @js($d->category === Category::IdDocument
                                                      ? "La pièce sera marquée retrouvée et la recherche s'arrêtera."
                                                      : "La recherche s'arrêtera et l'objet sera de nouveau dans C'est à moi."),
                                                  subject: @js($d->confirmSubject()),
                                                  confirmLabel: 'Oui, je l\'ai retrouvé',
                                              })">
                                            @csrf
                                            <button type="submit" class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-green-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-1.5 hover:bg-green-700">
                                                <x-lucide name="circle-check" class="w-4 h-4" /> Je l'ai retrouvé
                                            </button>
                                        </form>
                                    @endif
                                @endif

                                @if ($canRegisterMine)
                                    <a href="{{ route('citizen.declare', ['type' => 'mine', 'from_lost' => $d->id]) }}" data-register-mine
                                       class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-1.5">
                                        <x-lucide name="badge-check" class="w-4 h-4" /> Enregistrer dans C'est à moi
                                    </a>
                                @endif

                                {{-- Fiche C'est à moi active : céder l'objet à un acquéreur (section 5 bis) --}}
                                @if ($canTransfer)
                                    <button type="button" @click="transferOpen = true" data-transfer
                                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-indigo-200 text-indigo-700 text-sm font-semibold inline-flex items-center justify-center gap-1.5 hover:bg-indigo-50">
                                        <x-lucide name="arrow-right-left" class="w-4 h-4" /> J'ai cédé cet objet
                                    </button>
                                @endif

                                {{-- Fiche C'est à moi active : déclarer l'objet perdu --}}
                                @if ($canLoseAgain)
                                    <button type="button" @click="lostOpen = true" class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-red-200 text-red-600 text-sm font-semibold inline-flex items-center justify-center gap-1.5 hover:bg-red-50">
                                        <x-lucide name="search-x" class="w-4 h-4" /> Je l'ai perdu
                                    </button>
                                @endif

                                @if ($asksDeletionReason)
                                    <button type="button" @click="deleteOpen = true" data-delete-found
                                            class="sm:ml-auto w-full sm:w-auto px-4 py-2.5 rounded-xl text-gray-500 text-sm font-medium inline-flex items-center justify-center gap-1.5 hover:bg-red-50 hover:text-red-600">
                                        <x-lucide name="trash-2" class="w-4 h-4" /> Supprimer
                                    </button>
                                @elseif ($canDelete)
                                    <form method="POST" action="{{ space_route('declarations.destroy', $d) }}" class="sm:ml-auto"
                                          @submit.prevent="$store.confirm.submit($el, {
                                              title: 'Supprimer cette déclaration ?',
                                              message: 'Elle sera retirée définitivement de GesKa et ne pourra pas être récupérée.',
                                              subject: @js($d->confirmSubject()),
                                              confirmLabel: 'Supprimer',
                                              danger: true,
                                          })">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-full sm:w-auto px-4 py-2.5 rounded-xl text-gray-500 text-sm font-medium inline-flex items-center justify-center gap-1.5 hover:bg-red-50 hover:text-red-600">
                                            <x-lucide name="trash-2" class="w-4 h-4" /> Supprimer
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                </section>

                {{-- Liens fiche ↔ perte et restitution en cours : à droite sur ordinateur,
                     juste sous les détails sur mobile (avant correspondances et historique) --}}
                @if ($activeLoss || $ownRecord || $inRestitution)
                    <div class="space-y-6 lg:col-start-3 lg:row-start-1 lg:row-span-3">
                    {{-- Liens entre la fiche C'est à moi et sa perte --}}
                    @if ($activeLoss)
                        <a href="{{ space_route('declarations.show', $activeLoss) }}" data-lost-record
                           class="flex items-center gap-2 px-4 py-3 rounded-xl bg-red-50 border border-red-100 text-red-700 text-sm font-medium hover:bg-red-100">
                            <x-lucide name="search-x" class="w-4 h-4 flex-shrink-0" /> Objet perdu — voir la déclaration de perte
                        </a>
                    @endif
                    @if ($ownRecord)
                        <a href="{{ space_route('declarations.show', $ownRecord) }}"
                           class="flex items-center gap-2 px-4 py-3 rounded-xl bg-blue-50 border border-blue-100 text-blue-700 text-sm font-medium hover:bg-blue-100">
                            <x-lucide name="badge-check" class="w-4 h-4 flex-shrink-0" /> Voir la fiche C'est à moi
                        </a>
                    @endif

                    {{-- Restitution en cours : coordonnées de l'autre partie ; seul le propriétaire confirme (sections 7 et 9) --}}
                    @if ($inRestitution)
                        @php $contact = $restitution->contactFor($d); @endphp
                        <section class="rounded-2xl border border-amber-100 bg-amber-50 p-5 text-sm space-y-3">
                            <p class="font-semibold text-amber-800 flex items-center gap-2"><x-lucide name="handshake" class="w-4 h-4" /> Restitution en cours</p>
                            <p class="text-amber-700">
                                {{ $canConfirm
                                    ? "Convenez d'une remise en main propre, puis cliquez sur « J'ai récupéré mon objet »."
                                    : "Convenez d'une remise en main propre. Vous n'avez rien à confirmer : le propriétaire le fera dès qu'il aura récupéré son objet." }}
                            </p>
                            <div class="bg-white rounded-xl p-4 space-y-2">
                                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">
                                    {{ $d->type === DeclarationType::Lost ? 'A retrouvé cet objet' : 'Propriétaire de l\'objet' }}
                                </p>
                                <p class="font-semibold text-gray-800 flex items-center gap-2">
                                    <x-lucide :name="$contact['official'] ? 'shield-check' : 'user'" class="w-4 h-4 text-brand-600" /> {{ $contact['name'] }}
                                </p>
                                @if ($contact['phone'])
                                    <a href="tel:{{ $contact['phone'] }}" class="flex items-center gap-2 text-gray-600 hover:text-brand-600"><x-lucide name="phone" class="w-4 h-4" /> {{ $contact['phone'] }}</a>
                                @endif
                                <a href="mailto:{{ $contact['email'] }}" class="flex items-center gap-2 text-gray-600 hover:text-brand-600 break-all"><x-lucide name="mail" class="w-4 h-4 flex-shrink-0" /> {{ $contact['email'] }}</a>
                            </div>
                        </section>
                    @endif
                    </div>
                @endif

                {{-- Correspondances possibles d'une perte recherchée : aucune coordonnée avant "C'est mon objet" (section 6) --}}
                @if ($matches->isNotEmpty())
                    <section class="bg-white rounded-2xl shadow-lg p-6 lg:col-span-2" data-matches="{{ $matches->count() }}">
                        <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2 mb-1">
                            <x-lucide name="sparkles" class="w-5 h-5 text-green-600" />
                            {{ $matches->count() }} {{ $matches->count() > 1 ? 'correspondances possibles' : 'correspondance possible' }}
                        </h3>
                        <p class="text-sm text-gray-500 mb-5">Un objet trouvé pourrait être le vôtre.</p>

                        <div class="space-y-4">
                            @foreach ($matches as $found)
                                <div class="rounded-xl border border-gray-100 p-4 flex flex-col sm:flex-row gap-4">
                                    @if ($found->photoUrl())
                                        <img src="{{ $found->photoUrl() }}" alt="" class="w-full sm:w-32 h-32 object-contain bg-gray-50 rounded-lg cursor-zoom-in flex-shrink-0"
                                             @click="$store.viewer.show(@js($found->photoUrl()))">
                                    @endif
                                    <div class="flex-1 min-w-0">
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
                                            <form method="POST" action="{{ space_route('matches.dismiss', [$d, $found]) }}" class="flex-1"
                                                  @submit.prevent="$store.confirm.submit($el, {
                                                      title: 'Ce n\'est pas votre objet ?',
                                                      message: 'Cette correspondance ne vous sera plus proposée.',
                                                      confirmLabel: 'Écarter',
                                                  })">
                                                @csrf
                                                <button type="submit" class="w-full py-2.5 rounded-xl border border-gray-200 text-gray-600 text-sm font-medium hover:bg-gray-50">
                                                    Ce n'est pas mon objet
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ space_route('matches.claim', [$d, $found]) }}" class="flex-1"
                                                  @submit.prevent="$store.confirm.submit($el, {
                                                      title: 'Lancer la restitution de cet objet ?',
                                                      message: 'Vous confirmez que l\'objet trouvé est bien le vôtre. Vos coordonnées seront communiquées à la personne qui l\'a trouvé pour organiser la remise.',
                                                      subject: @js($d->confirmSubject()),
                                                      confirmLabel: 'Lancer la restitution',
                                                  })">
                                                @csrf
                                                <button type="submit" class="w-full py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-2">
                                                    <x-lucide name="handshake" class="w-4 h-4" /> C'est mon objet
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <p class="mt-4 text-xs text-amber-700 bg-amber-50 border border-amber-100 rounded-xl p-3 flex items-start gap-2">
                            <x-lucide name="shield-alert" class="w-4 h-4 flex-shrink-0" />
                            <span>Après « C'est mon objet », vous recevez les coordonnées de la personne qui l'a trouvé. La restitution sera terminée dès que <strong>vous</strong> confirmerez l'avoir récupéré.</span>
                        </p>
                    </section>
                @endif

                {{-- Historique de l'objet : chaque changement de statut, daté --}}
                <section class="bg-white rounded-2xl shadow-lg p-6 lg:col-span-2">
                    <h3 class="text-lg font-bold text-gray-800 mb-5">Historique</h3>
                    @if ($history->isEmpty())
                        <p class="text-sm text-gray-400">Déclaré le {{ $d->created_at->isoFormat('D MMMM YYYY') }}</p>
                    @else
                        <ol class="relative border-l border-gray-200 ml-3 space-y-5" data-history>
                            @foreach ($history as $event)
                                <li class="ml-6">
                                    <span class="absolute -left-3 w-6 h-6 rounded-full bg-brand-50 text-brand-600 flex items-center justify-center ring-4 ring-white">
                                        <x-lucide :name="$event->type->icon()" class="w-3.5 h-3.5" />
                                    </span>
                                    <p class="text-sm text-gray-700">{{ $event->label($viewer) }}</p>
                                    <p class="text-xs text-gray-400">{{ $event->created_at->isoFormat('D MMMM YYYY [à] HH[h]mm') }}</p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
        </div>

        {{-- Fenêtre « J'ai récupéré mon objet » : confirmation du propriétaire, avec un mot facultatif pour la personne qui l'a trouvé --}}
        @if ($canConfirm)
            <div x-show="confirmOpen" x-transition.opacity style="display: none" @keydown.escape.window="confirmOpen = false"
                 class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="confirmOpen = false" role="dialog" aria-modal="true">
                <form method="POST" action="{{ space_route('restitutions.confirm', $restitution) }}" class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto" data-confirm-window>
                    @csrf
                    <div class="p-6 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-gray-800">Vous avez récupéré cet objet ?</h3>
                        <p class="text-sm text-gray-500 mt-1">Confirmez uniquement s'il vous a bien été remis en main propre : la restitution sera terminée tout de suite, définitivement.</p>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                            <p class="font-semibold text-gray-800 truncate">{{ $d->title }}</p>
                            @if ($d->identifier)
                                <p class="text-sm text-gray-500 mt-0.5">{{ $d->identifierLabel() }} : <span class="font-mono font-bold text-gray-800">{{ $d->identifier }}</span></p>
                            @endif
                        </div>
                        <div>
                            <x-input-label for="restitution_message" :value="'Un mot pour '.$restitution->contactFor($d)['name'].' ? (facultatif)'" />
                            <textarea id="restitution_message" name="message" rows="3" maxlength="1000"
                                      class="{{ $inputClass }} resize-none" placeholder="Ex : Merci beaucoup d'avoir pris soin de mon téléphone !"></textarea>
                            <p class="text-xs text-gray-500 mt-1">Votre message arrivera dans sa boîte de réception. Vous pouvez laisser ce champ vide.</p>
                        </div>
                    </div>
                    <div class="px-6 pb-6 flex gap-3">
                        <button type="button" @click="confirmOpen = false" class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">Annuler</button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold">Oui, je l'ai récupéré</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Fenêtre "Je l'ai retrouvé" quand un objet trouvé correspond : est-ce la personne qui l'a trouvé qui l'a rendu ? --}}
        @if ($recoverViaFinder)
            <div x-show="recoverOpen" x-transition.opacity style="display: none" @keydown.escape.window="recoverOpen = false"
                 class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="recoverOpen = false" role="dialog" aria-modal="true">
                <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto" data-recover-window>
                    <div class="p-6 border-b border-gray-100 flex items-center justify-between gap-4">
                        <h3 class="text-lg font-bold text-gray-800">Je l'ai retrouvé</h3>
                        <button type="button" @click="recoverOpen = false" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100" aria-label="Fermer">
                            <x-lucide name="x" class="w-5 h-5" />
                        </button>
                    </div>
                    <div class="p-6 space-y-4">
                        @if ($exactMatch)
                            <p class="text-sm text-gray-600">
                                Un objet trouvé porte <strong>le même numéro</strong> : c'est le vôtre.
                                <strong>La personne qui l'a trouvé vous l'a-t-elle rendu ?</strong>
                                Si vous ne l'avez pas encore, fermez cette fenêtre et cliquez sur « C'est mon objet » pour obtenir ses coordonnées.
                            </p>
                        @else
                            <p class="text-sm text-gray-600">
                                Quelqu'un a déclaré avoir trouvé un objet qui pourrait être le vôtre.
                                <strong>Est-ce cette personne qui vous l'a rendu ?</strong>
                            </p>
                        @endif

                        @foreach ($exactMatch ? collect([$exactMatch]) : $matches as $found)
                            <div class="rounded-xl border border-gray-100 p-4">
                                <p class="font-semibold text-gray-800">{{ $found->title }}</p>
                                <p class="text-xs text-gray-500 mt-1">
                                    Trouvé {{ collect([$found->city, $found->location])->filter()->join(' — ') }}{{ $found->event_date ? ' • le '.$found->event_date->isoFormat('D MMMM YYYY') : '' }}
                                </p>
                                {{-- Déjà récupéré : la restitution est terminée tout de suite, sans étape intermédiaire --}}
                                <form method="POST" action="{{ space_route('matches.recover', [$d, $found]) }}" class="mt-3"
                                      @submit.prevent="$store.confirm.submit($el, {
                                          title: 'Vous avez récupéré cet objet ?',
                                          message: 'La restitution sera terminée tout de suite : votre perte est close et la personne qui l\'avait trouvé est prévenue.',
                                          subject: @js($d->confirmSubject()),
                                          confirmLabel: 'Oui, je l\'ai récupéré',
                                      })">
                                    @csrf
                                    <label for="recover_message_{{ $found->id }}" class="block text-sm font-medium text-gray-700">Un mot pour cette personne ? (facultatif)</label>
                                    <textarea id="recover_message_{{ $found->id }}" name="message" rows="2" maxlength="1000"
                                              class="{{ $inputClass }} resize-none mb-3" placeholder="Ex : Merci beaucoup de me l'avoir rendu !"></textarea>
                                    <button type="submit" data-recover-via="{{ $found->id }}" class="w-full py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-2">
                                        <x-lucide name="handshake" class="w-4 h-4" /> {{ $exactMatch ? "Oui, je l'ai récupéré" : "Oui, c'est cette personne" }}
                                    </button>
                                </form>
                            </div>
                        @endforeach

                        @unless ($exactMatch)
                            @if ($needsIdentifier || $needsPhoto)
                                <button type="button" @click="recoverOpen = false; foundOpen = true" data-recover-self
                                        class="w-full py-2.5 rounded-xl border border-gray-200 text-gray-600 text-sm font-medium hover:bg-gray-50">
                                    Non, je l'ai retrouvé moi-même
                                </button>
                            @else
                                <form method="POST" action="{{ space_route('declarations.mark-found', $d) }}"
                                      @submit.prevent="$store.confirm.submit($el, {
                                          title: 'Vous avez retrouvé cet objet ?',
                                          message: @js($d->category === Category::IdDocument
                                              ? "La pièce sera marquée retrouvée et la recherche s'arrêtera."
                                              : "La recherche s'arrêtera et l'objet sera de nouveau dans C'est à moi."),
                                          subject: @js($d->confirmSubject()),
                                          confirmLabel: 'Oui, je l\'ai retrouvé',
                                      })">
                                    @csrf
                                    <button type="submit" data-recover-self class="w-full py-2.5 rounded-xl border border-gray-200 text-gray-600 text-sm font-medium hover:bg-gray-50">
                                        Non, je l'ai retrouvé moi-même
                                    </button>
                                </form>
                            @endif
                        @endunless
                    </div>
                </div>
            </div>
        @endif

        {{-- Fenêtre "Je l'ai retrouvé" : photo et numéro pour créer la fiche C'est à moi --}}
        @if ($needsIdentifier || $needsPhoto)
            <div x-show="foundOpen" x-transition.opacity style="display: none" @keydown.escape.window="foundOpen = false"
                 class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="foundOpen = false" role="dialog" aria-modal="true">
                <form method="POST" action="{{ space_route('declarations.mark-found', $d) }}" enctype="multipart/form-data"
                      class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto"
                      @submit.prevent="$el.reportValidity() && $store.confirm.submit($el, {
                          title: 'Vous avez retrouvé cet objet ?',
                          message: 'La recherche s\'arrêtera et l\'objet sera enregistré dans C\'est à moi.',
                          subject: @js($d->confirmSubject()),
                          confirmLabel: 'Oui, je l\'ai retrouvé',
                      })">
                    @csrf
                    <div class="p-6 border-b border-gray-100 flex items-center justify-between gap-4">
                        <h3 class="text-lg font-bold text-gray-800">Je l'ai retrouvé</h3>
                        <button type="button" @click="foundOpen = false" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100" aria-label="Fermer">
                            <x-lucide name="x" class="w-5 h-5" />
                        </button>
                    </div>
                    <div class="p-6 space-y-4">
                        <p class="text-sm text-gray-500">
                            L'objet sera enregistré dans C'est à moi. Complétez ce qui manque pour qu'il soit reconnu si quelqu'un vérifie son numéro.
                        </p>
                        @if ($needsIdentifier)
                            <div>
                                <x-input-label for="identifier" :value="$d->identifierLabel().' *'" />
                                <input id="identifier" type="text" name="identifier" maxlength="64" required
                                       value="{{ $reopenFound ? old('identifier') : '' }}" placeholder="{{ $d->category->identifierPlaceholder() }}"
                                       class="{{ $inputClass }} font-mono">
                                <x-input-error :messages="$foundErrors->get('identifier')" class="mt-2" />
                            </div>
                        @endif
                        @if ($needsPhoto)
                            <div>
                                <x-input-label for="photo" value="Photo de preuve de possession *" />
                                <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required
                                       class="block mt-1 w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-brand-50 file:text-brand-700 file:font-medium">
                                <p class="text-xs text-gray-400 mt-1">Facture, boîte avec le numéro, objet en main...</p>
                                <x-input-error :messages="$foundErrors->get('photo')" class="mt-2" />
                            </div>
                        @endif
                    </div>
                    <div class="px-6 pb-6 flex gap-3">
                        <button type="button" @click="foundOpen = false" class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">Annuler</button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-green-600 text-white font-semibold hover:bg-green-700">Valider</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Fenêtre "Je l'ai perdu" : date et lieu, pré-remplis avec la dernière perte --}}
        @if ($canLoseAgain)
            @php
                $lostDate = $reopenLost ? old('event_date') : ($lastLoss?->event_date?->toDateString() ?? now()->toDateString());
                $lostCity = $reopenLost ? old('city') : ($lastLoss?->city ?? $viewer->city);
                $lostLocation = $reopenLost ? old('location') : $lastLoss?->location;
            @endphp
            <div x-show="lostOpen" x-transition.opacity style="display: none" @keydown.escape.window="lostOpen = false"
                 class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="lostOpen = false" role="dialog" aria-modal="true">
                <form method="POST" action="{{ route('citizen.declarations.lose-again', $d) }}"
                      class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto"
                      @submit.prevent="$el.reportValidity() && $store.confirm.submit($el, {
                          title: 'Déclarer cet objet perdu ?',
                          message: 'Il apparaîtra dans Objets perdus et GesKa le rapprochera des objets trouvés.',
                          subject: @js($d->confirmSubject()),
                          confirmLabel: 'Oui, je l\'ai perdu',
                          danger: true,
                      })">
                    @csrf
                    <div class="p-6 border-b border-gray-100 flex items-center justify-between gap-4">
                        <h3 class="text-lg font-bold text-gray-800">Je l'ai perdu</h3>
                        <button type="button" @click="lostOpen = false" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100" aria-label="Fermer">
                            <x-lucide name="x" class="w-5 h-5" />
                        </button>
                    </div>
                    <div class="p-6 space-y-4">
                        <p class="text-sm text-gray-500">
                            @if ($lastLoss)
                                Date et lieu de la dernière perte, à modifier s'il s'agit d'une nouvelle perte.
                            @else
                                Indiquez quand et où vous l'avez perdu.
                            @endif
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="event_date" value="Date de la perte *" />
                                <input id="event_date" type="date" name="event_date" value="{{ $lostDate }}" max="{{ now()->toDateString() }}" required class="{{ $inputClass }}">
                                <x-input-error :messages="$lostErrors->get('event_date')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="city" value="Ville *" />
                                <select id="city" name="city" required class="{{ $inputClass }}">
                                    <option value="">Choisir...</option>
                                    @foreach (config('geska.cities') as $city)
                                        <option value="{{ $city }}" @selected($lostCity === $city)>{{ $city }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$lostErrors->get('city')" class="mt-2" />
                            </div>
                        </div>
                        <div>
                            <x-input-label for="location" value="Lieu précis *" />
                            <input id="location" type="text" name="location" value="{{ $lostLocation }}" required maxlength="190"
                                   class="{{ $inputClass }}" placeholder="Ex : Grand Marché de Sankaryaré">
                            <x-input-error :messages="$lostErrors->get('location')" class="mt-2" />
                        </div>
                    </div>
                    <div class="px-6 pb-6 flex gap-3">
                        <button type="button" @click="lostOpen = false" class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">Annuler</button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-red-600 text-white font-semibold hover:bg-red-700">Déclarer perdu</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Fenêtre « J'ai cédé cet objet » : compte GesKa du nouveau détenteur, qui devra accepter --}}
        @if ($canTransfer)
            <div x-show="transferOpen" x-transition.opacity style="display: none" @keydown.escape.window="transferOpen = false"
                 class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="transferOpen = false" role="dialog" aria-modal="true">
                <form method="POST" action="{{ route('citizen.transfers.store', $d) }}" data-transfer-form
                      class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto"
                      @submit.prevent="$el.reportValidity() && $store.confirm.submit($el, {
                          title: 'Céder cet objet ?',
                          message: 'Il passera au nom du nouveau détenteur dès qu\'il aura accepté, avec son historique. Vous ne pourrez plus le déclarer perdu.',
                          subject: @js($d->confirmSubject()),
                          confirmLabel: 'Proposer la cession',
                      })">
                    @csrf
                    <div class="p-6 border-b border-gray-100 flex items-center justify-between gap-4">
                        <h3 class="text-lg font-bold text-gray-800">J'ai cédé cet objet</h3>
                        <button type="button" @click="transferOpen = false" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100" aria-label="Fermer">
                            <x-lucide name="x" class="w-5 h-5" />
                        </button>
                    </div>
                    <div class="p-6 space-y-4">
                        <p class="text-sm text-gray-500">Vous l'avez vendu ou donné ? Indiquez le compte GesKa de la personne qui l'a reçu : elle devra accepter la cession, et l'objet passera alors à son nom.</p>
                        <div>
                            <x-input-label for="recipient" value="Email ou téléphone de son compte GesKa *" />
                            <input id="recipient" type="text" name="recipient" value="{{ old('recipient') }}" required maxlength="190" autocomplete="off"
                                   class="{{ $inputClass }}" placeholder="Ex : awa@example.com ou 70 11 22 33">
                            <x-input-error :messages="$transferErrors->get('recipient')" class="mt-2" />
                        </div>
                        <p class="text-xs text-gray-500 bg-gray-50 rounded-xl p-3 flex items-start gap-2">
                            <x-lucide name="shield-check" class="w-4 h-4 flex-shrink-0 text-gray-400" />
                            <span>Le nouveau détenteur verra l'historique de l'objet, mais jamais votre nom ni votre preuve de possession.</span>
                        </p>
                    </div>
                    <div class="px-6 pb-6 flex gap-3">
                        <button type="button" @click="transferOpen = false" class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">Annuler</button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold">Proposer la cession</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Fenêtre « Supprimer » d'un objet trouvé : raison obligatoire, transmise à l'équipe GesKa --}}
        @if ($asksDeletionReason)
            <div x-show="deleteOpen" x-transition.opacity style="display: none" @keydown.escape.window="deleteOpen = false"
                 class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="deleteOpen = false" role="dialog" aria-modal="true">
                <form method="POST" action="{{ space_route('declarations.destroy', $d) }}" data-delete-reason
                      x-data="{ reason: @js(old('reason')) }"
                      class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto"
                      @submit.prevent="$el.reportValidity() && $store.confirm.submit($el, {
                          title: 'Supprimer cet objet trouvé ?',
                          message: 'Son propriétaire ne pourra plus le retrouver sur GesKa.',
                          subject: @js($d->confirmSubject()),
                          confirmLabel: 'Supprimer',
                          danger: true,
                      })">
                    @csrf
                    @method('DELETE')
                    <div class="p-6 border-b border-gray-100 flex items-center justify-between gap-4">
                        <h3 class="text-lg font-bold text-gray-800">Pourquoi supprimer cet objet ?</h3>
                        <button type="button" @click="deleteOpen = false" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100" aria-label="Fermer">
                            <x-lucide name="x" class="w-5 h-5" />
                        </button>
                    </div>
                    <div class="p-6 space-y-4">
                        <p class="flex items-start gap-2 p-3 rounded-xl bg-amber-50 border border-amber-100 text-sm text-amber-800">
                            <x-lucide name="triangle-alert" class="w-4 h-4 mt-0.5 flex-shrink-0" />
                            <span>Quelqu'un cherche peut-être cet objet. Indiquez la raison de la suppression : elle est transmise à l'équipe GesKa.</span>
                        </p>
                        <fieldset class="space-y-2">
                            <legend class="sr-only">Raison de la suppression</legend>
                            @foreach ($deletionReasons as $key => $label)
                                <label class="flex items-center gap-3 p-3 rounded-xl border border-gray-200 cursor-pointer text-sm text-gray-700 has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50">
                                    <input type="radio" name="reason" value="{{ $key }}" x-model="reason" required class="text-brand-600 focus:ring-brand-500">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </fieldset>
                        <x-input-error :messages="$deleteErrors->get('reason')" />
                        <div>
                            <label for="deletion_details" class="block font-medium text-sm text-gray-700">
                                Précisez <span x-show="reason === 'other'">*</span><span x-show="reason !== 'other'" class="text-gray-400 font-normal">(facultatif)</span>
                            </label>
                            <textarea id="deletion_details" name="details" rows="3" minlength="10" maxlength="400" :required="reason === 'other'"
                                      class="{{ $inputClass }} resize-none" placeholder="Ex : rendu au propriétaire au marché de Rood Woko le 12 octobre">{{ old('details') }}</textarea>
                            <x-input-error :messages="$deleteErrors->get('details')" class="mt-2" />
                        </div>
                    </div>
                    <div class="px-6 pb-6 flex gap-3">
                        <button type="button" @click="deleteOpen = false" class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">Annuler</button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-red-600 text-white font-semibold hover:bg-red-700">Supprimer</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-space-layout>
