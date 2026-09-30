{{--
    Carte d'une déclaration dans les listes de l'espace (docs/regles-et-parcours.md, section 12) :
    photo ou pictogramme + badge de statut, titre, catégorie, lieu et date,
    numéro en gras. Toute la carte ouvre la fenêtre de l'objet : détails,
    actions permises (chacune confirmée avant envoi) et historique de l'objet.
--}}
@props(['declaration'])

@use('App\Enums\Category')
@use('App\Enums\DeclarationStatus')
@use('App\Enums\DeclarationType')

@php
    $d = $declaration;
    $viewer = auth()->user();
    $place = collect([$d->city, $d->location])->filter()->join(' — ');
    $date = $d->event_date?->isoFormat('D MMMM YYYY');
    $photo = $d->photoUrl();
    $restitution = $d->restitution();
    $matches = $d->relationLoaded('matches') ? $d->matches : collect();
    $inRestitution = $restitution && ! $restitution->isCompleted();
    $isLostRecord = $d->type === DeclarationType::Mine && $d->status === DeclarationStatus::Lost;

    // Actions possibles
    $canConfirm = $inRestitution && ! $restitution->confirmedBy($d);
    $canMarkFound = $d->type === DeclarationType::Lost && $d->status === DeclarationStatus::Searching;
    $canLoseAgain = $d->type === DeclarationType::Mine && $d->status === DeclarationStatus::Owned;
    $canDelete = $viewer->can('delete', $d);

    // "Je l'ai retrouvé" crée la fiche C'est à moi : photo et numéro demandés s'ils manquent
    $createsRecord = $canMarkFound && ! $d->mine_declaration_id && $d->category !== Category::IdDocument;
    $needsIdentifier = $createsRecord && ! $d->identifier;
    $needsPhoto = $createsRecord && ! $d->photo_path;

    // "Je l'ai perdu" : date et lieu de la dernière perte, modifiables
    $lastLoss = $canLoseAgain ? $d->lossDeclarations()->latest('id')->first() : null;

    // Formulaire refusé : la fenêtre se rouvre avec les erreurs
    $foundErrors = $errors->getBag('markFound'.$d->id);
    $lostErrors = $errors->getBag('loseAgain'.$d->id);
    $reopenFound = $foundErrors->any();
    $reopenLost = $lostErrors->any();

    $history = $d->objectHistory();
    $inputClass = 'block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm';
@endphp

<article x-data="{ details: @js($reopenFound || $reopenLost), matchesOpen: false, contactOpen: false, foundOpen: @js($reopenFound), lostOpen: @js($reopenLost) }"
         @click="details = true" @keydown.enter="details = true" role="button" tabindex="0"
         class="bg-white rounded-2xl shadow-lg overflow-hidden flex flex-col cursor-pointer hover:shadow-xl hover:-translate-y-0.5 transition-all focus:outline-none focus:ring-2 focus:ring-brand-400"
         data-declaration="{{ $d->id }}">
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

        {{-- Fiche C'est à moi d'un objet actuellement perdu --}}
        @if ($isLostRecord)
            <p class="mt-3 flex items-center gap-1.5 px-3 py-2 rounded-lg bg-red-50 border border-red-100 text-red-700 text-xs font-medium" data-lost-record>
                <x-lucide name="search-x" class="w-4 h-4 flex-shrink-0" /> Objet perdu : il est recherché dans Objets perdus
            </p>
        @endif

        {{-- Correspondances possibles d'une perte encore recherchée (section 6) --}}
        @if ($matches->isNotEmpty())
            <button type="button" @click.stop="matchesOpen = true" data-matches="{{ $matches->count() }}"
                    class="mt-3 w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-green-50 border border-green-200 text-green-700 text-xs font-semibold hover:bg-green-100 transition-colors">
                <x-lucide name="sparkles" class="w-4 h-4" />
                {{ $matches->count() }} {{ $matches->count() > 1 ? 'correspondances possibles' : 'correspondance possible' }}
            </button>
        @endif

        {{-- Restitution en cours : chaque partie confirme la remise (section 7) --}}
        @if ($inRestitution)
            <p @class(['text-xs mt-3 flex items-start gap-1', 'text-green-600' => ! $canConfirm, 'text-amber-600' => $canConfirm])>
                <x-lucide :name="$canConfirm ? 'clock' : 'circle-check'" class="w-3.5 h-3.5 mt-px flex-shrink-0" />
                {{ $canConfirm ? 'Restitution en cours : confirmez la remise une fois faite' : "Vous avez confirmé — en attente de l'autre partie" }}
            </p>
        @endif
    </div>

    <div class="px-5 py-3 border-t border-gray-100 flex items-center justify-between text-sm text-gray-500">
        <span>Détails et historique</span>
        <x-lucide name="chevron-right" class="w-4 h-4" />
    </div>

    {{-- ===================== Fenêtre de l'objet ===================== --}}
    <template x-teleport="body">
        <div x-show="details" x-transition.opacity style="display: none" @keydown.escape.window="details = false"
             class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-gray-900/60" @click.self="details = false"
             role="dialog" aria-modal="true" data-details="{{ $d->id }}">
            <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-100 flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <h3 class="text-lg font-bold text-gray-800 truncate">{{ $d->title }}</h3>
                        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-xs font-medium {{ $d->status->badgeClasses() }}">{{ $d->statusLabel() }}</span>
                    </div>
                    <button type="button" @click="details = false" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-600" aria-label="Fermer">
                        <x-lucide name="x" class="w-5 h-5" />
                    </button>
                </div>

                <div class="p-6 space-y-6">
                    <div>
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

                        <dl class="divide-y divide-gray-100 text-sm">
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
                        </dl>
                        @if ($d->description)
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mt-4 mb-1.5">
                                {{ $d->type === DeclarationType::Mine ? 'Preuve de possession' : 'Description' }}
                            </p>
                            <p class="text-sm text-gray-600 whitespace-pre-line">{{ $d->description }}</p>
                        @endif
                    </div>

                    @if ($isLostRecord)
                        <a href="{{ route('citizen.lost') }}" class="flex items-center gap-2 px-4 py-3 rounded-xl bg-red-50 border border-red-100 text-red-700 text-sm font-medium hover:bg-red-100">
                            <x-lucide name="search-x" class="w-4 h-4 flex-shrink-0" /> Objet perdu — voir la déclaration de perte
                        </a>
                    @endif

                    {{-- Restitution en cours : état des confirmations et coordonnées de l'autre partie (sections 7 et 9) --}}
                    @if ($inRestitution)
                        @php $otherConfirmed = $restitution->confirmedBy($restitution->otherSide($d)); @endphp
                        <div class="rounded-xl border border-amber-100 bg-amber-50 p-4 text-sm space-y-2">
                            <p class="font-semibold text-amber-800 flex items-center gap-2"><x-lucide name="handshake" class="w-4 h-4" /> Restitution en cours</p>
                            <p class="text-amber-700">
                                {{ ! $canConfirm
                                    ? "Vous avez confirmé — en attente de l'autre partie"
                                    : ($otherConfirmed ? "L'autre partie a confirmé : confirmez à votre tour une fois l'objet remis" : "Confirmez la remise une fois l'objet rendu en main propre") }}
                            </p>
                            <button type="button" @click="contactOpen = true" class="inline-flex items-center gap-1.5 text-xs font-medium text-brand-600 hover:underline">
                                <x-lucide name="user" class="w-3.5 h-3.5" />
                                {{ $d->type === DeclarationType::Lost ? 'Voir qui a retrouvé cet objet' : 'Voir les coordonnées du propriétaire' }}
                            </button>
                        </div>
                    @endif

                    @if ($matches->isNotEmpty())
                        <button type="button" @click="matchesOpen = true"
                                class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm font-semibold hover:bg-green-100 transition-colors">
                            <x-lucide name="sparkles" class="w-4 h-4" />
                            Voir {{ $matches->count() > 1 ? 'les '.$matches->count().' correspondances possibles' : 'la correspondance possible' }}
                        </button>
                    @endif

                    {{-- Actions permises --}}
                    @if ($canConfirm || $canMarkFound || $canLoseAgain || $canDelete)
                        <div class="flex flex-wrap gap-2" data-actions>
                            @if ($canConfirm)
                                <form method="POST" action="{{ route('citizen.restitutions.confirm', $restitution) }}"
                                      @submit.prevent="$store.confirm.submit($el, {
                                          title: 'Confirmer la remise de cet objet ?',
                                          message: 'Confirmez uniquement si l\'objet a bien été remis en main propre. Dès que les deux parties ont confirmé, la restitution est close définitivement.',
                                          subject: @js($d->confirmSubject()),
                                          confirmLabel: 'Oui, remis en main propre',
                                      })">
                                    @csrf
                                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center gap-1.5">
                                        <x-lucide name="check-check" class="w-4 h-4" /> Confirmer la remise
                                    </button>
                                </form>
                            @endif

                            {{-- Perte recherchée : je l'ai retrouvée moi-même --}}
                            @if ($canMarkFound)
                                @if ($needsIdentifier || $needsPhoto)
                                    <button type="button" @click="foundOpen = true" class="px-4 py-2.5 rounded-xl bg-green-600 text-white text-sm font-semibold inline-flex items-center gap-1.5 hover:bg-green-700">
                                        <x-lucide name="circle-check" class="w-4 h-4" /> Je l'ai retrouvé
                                    </button>
                                @else
                                    <form method="POST" action="{{ route('citizen.declarations.mark-found', $d) }}"
                                          @submit.prevent="$store.confirm.submit($el, {
                                              title: 'Vous avez retrouvé cet objet ?',
                                              message: @js($d->category === Category::IdDocument
                                                  ? "La pièce sera marquée retrouvée et la recherche s'arrêtera."
                                                  : "La recherche s'arrêtera et l'objet sera de nouveau dans C'est à moi."),
                                              subject: @js($d->confirmSubject()),
                                              confirmLabel: 'Oui, je l\'ai retrouvé',
                                          })">
                                        @csrf
                                        <button type="submit" class="px-4 py-2.5 rounded-xl bg-green-600 text-white text-sm font-semibold inline-flex items-center gap-1.5 hover:bg-green-700">
                                            <x-lucide name="circle-check" class="w-4 h-4" /> Je l'ai retrouvé
                                        </button>
                                    </form>
                                @endif
                            @endif

                            {{-- Fiche C'est à moi active : déclarer l'objet perdu --}}
                            @if ($canLoseAgain)
                                <button type="button" @click="lostOpen = true" class="px-4 py-2.5 rounded-xl border border-red-200 text-red-600 text-sm font-semibold inline-flex items-center gap-1.5 hover:bg-red-50">
                                    <x-lucide name="search-x" class="w-4 h-4" /> Je l'ai perdu
                                </button>
                            @endif

                            @if ($canDelete)
                                <form method="POST" action="{{ route('citizen.declarations.destroy', $d) }}" class="ml-auto"
                                      @submit.prevent="$store.confirm.submit($el, {
                                          title: 'Supprimer cette déclaration ?',
                                          message: 'Elle sera retirée définitivement de GesKa et ne pourra pas être récupérée.',
                                          subject: @js($d->confirmSubject()),
                                          confirmLabel: 'Supprimer',
                                          danger: true,
                                      })">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-4 py-2.5 rounded-xl text-gray-500 text-sm font-medium inline-flex items-center gap-1.5 hover:bg-red-50 hover:text-red-600">
                                        <x-lucide name="trash-2" class="w-4 h-4" /> Supprimer
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif

                    {{-- Historique de l'objet : chaque changement de statut, daté --}}
                    <div>
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">Historique</p>
                        @if ($history->isEmpty())
                            <p class="text-sm text-gray-400">Déclaré le {{ $d->created_at->isoFormat('D MMMM YYYY') }}</p>
                        @else
                            <ol class="relative border-l border-gray-200 ml-3 space-y-4" data-history>
                                @foreach ($history as $event)
                                    <li class="ml-5">
                                        <span class="absolute -left-3 w-6 h-6 rounded-full bg-brand-50 text-brand-600 flex items-center justify-center ring-4 ring-white">
                                            <x-lucide :name="$event->type->icon()" class="w-3.5 h-3.5" />
                                        </span>
                                        <p class="text-sm text-gray-700">{{ $event->label($viewer) }}</p>
                                        <p class="text-xs text-gray-400">{{ $event->created_at->isoFormat('D MMMM YYYY [à] HH[h]mm') }}</p>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </template>

    {{-- Fenêtre "Je l'ai retrouvé" : photo et numéro pour créer la fiche C'est à moi --}}
    @if ($needsIdentifier || $needsPhoto)
        <template x-teleport="body">
            <div x-show="foundOpen" x-transition.opacity style="display: none" @keydown.escape.window="foundOpen = false"
                 class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="foundOpen = false" role="dialog" aria-modal="true">
                <form method="POST" action="{{ route('citizen.declarations.mark-found', $d) }}" enctype="multipart/form-data"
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
                                <x-input-label for="identifier-{{ $d->id }}" :value="$d->identifierLabel().' *'" />
                                <input id="identifier-{{ $d->id }}" type="text" name="identifier" maxlength="64" required
                                       value="{{ $reopenFound ? old('identifier') : '' }}" placeholder="{{ $d->category->identifierPlaceholder() }}"
                                       class="{{ $inputClass }} font-mono">
                                <x-input-error :messages="$foundErrors->get('identifier')" class="mt-2" />
                            </div>
                        @endif
                        @if ($needsPhoto)
                            <div>
                                <x-input-label for="photo-{{ $d->id }}" value="Photo de preuve de possession *" />
                                <input id="photo-{{ $d->id }}" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required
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
        </template>
    @endif

    {{-- Fenêtre "Je l'ai perdu" : date et lieu, pré-remplis avec la dernière perte --}}
    @if ($canLoseAgain)
        @php
            $lostDate = $reopenLost ? old('event_date') : ($lastLoss?->event_date?->toDateString() ?? now()->toDateString());
            $lostCity = $reopenLost ? old('city') : ($lastLoss?->city ?? $viewer->city);
            $lostLocation = $reopenLost ? old('location') : $lastLoss?->location;
        @endphp
        <template x-teleport="body">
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
                                <x-input-label for="event_date-{{ $d->id }}" value="Date de la perte *" />
                                <input id="event_date-{{ $d->id }}" type="date" name="event_date" value="{{ $lostDate }}" max="{{ now()->toDateString() }}" required class="{{ $inputClass }}">
                                <x-input-error :messages="$lostErrors->get('event_date')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="city-{{ $d->id }}" value="Ville *" />
                                <select id="city-{{ $d->id }}" name="city" required class="{{ $inputClass }}">
                                    <option value="">Choisir...</option>
                                    @foreach (config('geska.cities') as $city)
                                        <option value="{{ $city }}" @selected($lostCity === $city)>{{ $city }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$lostErrors->get('city')" class="mt-2" />
                            </div>
                        </div>
                        <div>
                            <x-input-label for="location-{{ $d->id }}" value="Lieu précis *" />
                            <input id="location-{{ $d->id }}" type="text" name="location" value="{{ $lostLocation }}" required maxlength="190"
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
        </template>
    @endif

    {{-- Fenêtre "Correspondances possibles" : aucune coordonnée avant "C'est mon objet" --}}
    @if ($matches->isNotEmpty())
        <template x-teleport="body">
            <div x-show="matchesOpen" x-transition.opacity style="display: none" @keydown.escape.window="matchesOpen = false"
                 class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="matchesOpen = false" role="dialog" aria-modal="true">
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
                 class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="contactOpen = false" role="dialog" aria-modal="true">
                <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full">
                    <div class="p-6 border-b border-gray-100 flex items-center justify-between gap-4">
                        <h3 class="text-lg font-bold text-gray-800">{{ $d->type === DeclarationType::Lost ? 'A retrouvé cet objet' : 'Propriétaire de l\'objet' }}</h3>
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
</article>
