{{--
    Nouvelle déclaration (docs/regles-et-parcours.md, sections 3, 4, 5 et 12).
    Le formulaire s'adapte à la catégorie (Alpine) : une pièce d'identité n'a
    ni marque, ni description, ni photo, mais un type et un numéro ; un téléphone
    ou un ordinateur a son numéro juste après la catégorie, puis marque et modèle. Les champs qui
    ne s'appliquent pas sont désactivés : ni exigés, ni envoyés.
--}}
@use('App\Enums\Category')
@use('App\Enums\DeclarationType')
@use('App\Enums\IdDocumentType')

@php
    $types = [
        'lost' => ['label' => "J'ai perdu", 'icon' => 'search', 'title' => 'Déclarer un objet perdu',
            'intro' => "Décrivez votre objet pour qu'on puisse vous le rendre si quelqu'un le retrouve."],
        'found' => ['label' => "J'ai trouvé", 'icon' => 'package-check', 'title' => 'Déclarer un objet trouvé',
            'intro' => "Décrivez l'objet trouvé pour aider son propriétaire à le récupérer."],
        'mine' => ['label' => "C'est à moi", 'icon' => 'badge-check', 'title' => "Enregistrer un objet qui m'appartient",
            'intro' => 'Associez un appareil à votre compte, avec une preuve de possession.'],
    ];
    // Autorité : signalements officiels, libellés « perdu / volé » et « saisi / trouvé », jamais C'est à moi
    $isAuthority = auth()->user()->isAuthority();
    if ($isAuthority) {
        $types = [
            'lost' => ['label' => 'Perdu / volé', 'icon' => 'search', 'title' => 'Signaler un objet perdu ou volé',
                'intro' => "Objet déclaré perdu ou volé auprès de votre service : il sera rapproché des objets trouvés."],
            'found' => ['label' => 'Saisi / trouvé', 'icon' => 'package-check', 'title' => 'Signaler un objet saisi ou trouvé',
                'intro' => 'Objet saisi ou déposé auprès de votre service : son propriétaire sera prévenu en cas de correspondance.'],
        ];
    }
    $isMine = $type === DeclarationType::Mine;
    $categories = collect(Category::cases())->filter(fn (Category $c) => ! $type || $c->allowsType($type));

    // Aide "où trouver le numéro" : après une perte, l'appareil n'est plus en main
    $hints = [
        'phone' => $type === DeclarationType::Lost
            ? "L'IMEI est inscrit sur le carton d'emballage du téléphone (ou sur la facture d'achat)."
            : 'Composez *#06# sur le téléphone pour afficher son IMEI.',
        'computer' => $type === DeclarationType::Lost
            ? "L'adresse MAC figure souvent sur l'étiquette sous l'ordinateur ou sur son carton."
            : "Elle se trouve dans les paramètres Wi-Fi de l'ordinateur (section « À propos » ou « État »).",
        'id_document' => '',
    ];
    $identifierFields = $categories->mapWithKeys(fn (Category $c) => [
        $c->value => ['label' => $c->identifierLabel(), 'placeholder' => $c->identifierPlaceholder(), 'hint' => $hints[$c->value]],
    ]);

    // Hors perte déclarée depuis une de ses fiches (numéro repris tel quel) : le numéro est vérifié dès la saisie
    $checksNumber = $type && ! $fromMine;

    // Remplissage par étapes. Après un refus du serveur, on rouvre l'étape du premier champ en erreur.
    $stepLabels = [
        'id' => 'Identification',
        'details' => 'Description',
        'where' => 'Lieu et date',
    ];
    $errorStep = match (true) {
        $errors->hasAny(['category', 'identifier', 'id_document_type']) => 'id',
        $errors->hasAny(['brand', 'model', 'description', 'photo']) => 'details',
        $errors->hasAny(['event_date', 'city', 'location']) && ! $isMine => 'where',
        default => 'id',
    };

    $source = $fromMine ?? $fromLost;
    $selectedCategory = old('category', $source?->category->value);
    $inputClass = 'block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500';
@endphp

<x-space-layout title="Nouvelle déclaration" :active="$active">
    <div class="max-w-3xl mx-auto">

        {{-- Choix du type (depuis la Vue d'ensemble) --}}
        @if ($fromOverview)
            <div @class(['mb-6' => $type])>
                @unless ($type)
                    <h2 class="text-xl font-bold text-gray-800 mb-1">Que souhaitez-vous déclarer ?</h2>
                    <p class="text-gray-500 mb-6">Choisissez le type de déclaration.</p>
                @endunless
                <div @class(['grid grid-cols-1 gap-3', 'sm:grid-cols-3' => count($types) === 3, 'sm:grid-cols-2' => count($types) === 2])>
                    @foreach ($types as $key => $t)
                        @php $selected = $type?->value === $key; @endphp
                        <a href="{{ space_route('declare', ['type' => $key, 'from' => 'overview']) }}"
                           @class(['flex items-center gap-3 p-4 rounded-2xl border-2 transition-all',
                                   'border-brand-400 bg-brand-50' => $selected,
                                   'border-gray-200 bg-white hover:border-brand-300' => ! $selected])>
                            <span @class(['w-10 h-10 rounded-xl flex items-center justify-center', 'bg-brand-100 text-brand-600' => $selected, 'bg-gray-100 text-gray-500' => ! $selected])>
                                <x-lucide :name="$t['icon']" class="w-5 h-5" />
                            </span>
                            <span @class(['font-semibold', 'text-brand-700' => $selected, 'text-gray-700' => ! $selected])>{{ $t['label'] }}</span>
                        </a>
                    @endforeach
                </div>
                @unless ($type)
                    <a href="{{ route($cancelRoute) }}" class="inline-block mt-6 text-sm text-gray-500 hover:text-gray-700">← Retour</a>
                @endunless
            </div>
        @endif

        @if ($type)
            <div class="bg-white rounded-2xl shadow-lg p-6 md:p-8"
                 x-data="{
                     category: @js($selectedCategory),
                     fields: @js($identifierFields),
                     photoPreview: null,
                     mineMatch: null,
                     get isIdDocument() { return this.category === 'id_document' },
                     previewPhoto(event) {
                         const file = event.target.files[0];
                         if (file && file.size > {{ config('geska.photo_max_kb') }} * 1024) {
                             alert('Image trop lourde (2 Mo maximum).');
                             event.target.value = '';
                             this.photoPreview = null;
                             return;
                         }
                         this.photoPreview = file ? URL.createObjectURL(file) : null;
                     },
                     async lookupMine(identifier) {
                         this.mineMatch = null;
                         if (! identifier.trim() || ! this.category) return;
                         const params = new URLSearchParams({ category: this.category, identifier });
                         const response = await fetch(@js(route('citizen.declare.lookup-mine')) + '?' + params, { headers: { Accept: 'application/json' } });
                         if (response.ok) this.mineMatch = (await response.json()).match;
                     },
                     // Numéro vérifié dès la saisie et au bouton « Suivant » : mal formé, ou déjà revendiqué par un autre compte
                     conflict: null,
                     numberError: null,
                     contactAction: @js(route('declarations.contact', '__ID__')),
                     number() { return (this.isIdDocument ? this.$refs.documentNumber : this.$refs.identifier).value },
                     async checkNumber() {
                         const identifier = this.number();
                         this.conflict = null;
                         this.numberError = null;
                         if (! @js($checksNumber) || ! identifier.trim() || ! this.category) return;
                         const params = new URLSearchParams({ type: @js($type->value), category: this.category, identifier, id_document_type: this.$refs.documentType.value });
                         try {
                             const response = await fetch(@js(space_route('declare.check-number')) + '?' + params, { headers: { Accept: 'application/json' } });
                             if (! response.ok) return; // limite de fréquence : le serveur revérifie à l'enregistrement
                             const data = await response.json();
                             this.conflict = data.conflict;
                             this.numberError = data.error ?? null;
                         } catch (e) {}
                     },

                     // Remplissage par étapes : identification, puis description, puis lieu et date
                     step: @js($errorStep),
                     checking: false,
                     photoMissing: false,
                     labels: @js($stepLabels),
                     get steps() { return ['id', ...(this.isIdDocument ? [] : ['details']), ...(@js(! $isMine) ? ['where'] : [])] },
                     get stepIndex() { return Math.max(0, this.steps.indexOf(this.step)) },
                     get isLast() { return this.stepIndex === this.steps.length - 1 },
                     get blocked() { return !! (this.numberError || (this.conflict && this.conflict.blocking)) },
                     // Champs de l'étape affichée : le navigateur signale le premier qui manque
                     validStep() {
                         this.photoMissing = false;
                         for (const field of this.$root.querySelectorAll('[data-form-step=' + this.step + '] :is(input, select, textarea)')) {
                             if (field.disabled || field.getAttribute('form') || field.checkValidity()) continue;
                             if (field.type === 'file') this.photoMissing = true; else field.reportValidity();
                             return false;
                         }
                         return true;
                     },
                     async next() {
                         if (! this.validStep()) return;
                         if (this.step === 'id') {
                             this.checking = true;
                             await this.checkNumber();
                             this.checking = false;
                             if (this.blocked) return;
                         }
                         this.go(this.steps[this.stepIndex + 1]);
                     },
                     prev() { this.go(this.steps[this.stepIndex - 1]) },
                     // Nouvelle étape, ramenée en haut de l'écran. Défilement immédiat : animé, il retardait l'affichage de l'étape.
                     go(step) {
                         this.step = step;
                         this.$nextTick(() => this.$root.scrollIntoView({ block: 'start' }));
                     },
                 }"
                 x-init="$watch('category', () => { step = 'id'; checkNumber() }); $nextTick(() => checkNumber())">
                <h2 class="text-xl font-bold text-gray-800 mb-1">{{ $types[$type->value]['title'] }}</h2>
                <p class="text-gray-500 text-sm mb-8">{{ $types[$type->value]['intro'] }}</p>

                @if ($isAuthority)
                    <p class="flex items-center gap-2 p-4 mb-8 rounded-xl bg-indigo-50 border border-indigo-100 text-sm text-indigo-800">
                        <x-lucide name="shield-check" class="w-5 h-5 flex-shrink-0 text-indigo-600" />
                        <span>Signalement officiel : il portera le badge « Officiel » et le nom de votre service, <strong>{{ auth()->user()->name }}</strong>.</span>
                    </p>
                @endif

                @if ($fromMine)
                    <div class="flex items-center gap-4 p-4 mb-8 rounded-xl bg-blue-50 border border-blue-100">
                        @if ($fromMine->photoUrl())
                            <img src="{{ $fromMine->photoUrl() }}" alt="" class="w-14 h-14 rounded-lg object-cover flex-shrink-0 border border-blue-100">
                        @endif
                        <div class="text-sm text-blue-800">
                            <p class="font-semibold">Informations reprises de « {{ $fromMine->title }} » (C'est à moi)</p>
                            <p class="text-blue-700 mt-0.5">Indiquez simplement quand et où vous l'avez perdu. Sa photo sera reprise, sauf si vous en choisissez une autre.</p>
                        </div>
                    </div>
                @endif

                @if ($fromLost)
                    <div class="flex items-start gap-3 p-4 mb-8 rounded-xl bg-green-50 border border-green-100 text-sm text-green-800">
                        <x-lucide name="party-popper" class="w-5 h-5 flex-shrink-0 text-green-600" />
                        <div>
                            <p class="font-semibold">Informations reprises de « {{ $fromLost->title }} », que vous avez récupéré</p>
                            <p class="text-green-700 mt-0.5">Ajoutez une photo de preuve de possession (facture, photo de l'objet...) pour l'enregistrer comme vôtre.</p>
                        </div>
                    </div>
                @endif

                {{-- Entrée dans un champ : passe à l'étape suivante au lieu d'envoyer un formulaire incomplet --}}
                <form method="POST" action="{{ space_route('declare.store') }}" enctype="multipart/form-data" class="space-y-6"
                      @keydown.enter="if ($event.target.tagName !== 'TEXTAREA' && ! isLast) { $event.preventDefault(); next() }"
                      @submit.prevent="$store.confirm.submit($el, {
                          title: @js($isMine ? 'Enregistrer cet objet comme le vôtre ?' : 'Publier cette déclaration ?'),
                          message: 'Vérifiez vos informations : le numéro ne pourra plus être modifié ensuite.',
                          confirmLabel: @js($isMine ? 'Enregistrer' : 'Publier'),
                      })">
                    @csrf
                    <input type="hidden" name="type" value="{{ $type->value }}">
                    @if ($fromMine)
                        <input type="hidden" name="from_mine_id" value="{{ $fromMine->id }}">
                    @endif
                    @if ($fromLost)
                        <input type="hidden" name="from_lost_id" value="{{ $fromLost->id }}">
                    @endif

                    {{-- Étapes : le numéro est vérifié avant de remplir la suite --}}
                    <ol class="flex items-center gap-2 text-sm" aria-label="Étapes de la déclaration" data-stepper>
                        <template x-for="(key, index) in steps" :key="key">
                            <li class="flex items-center gap-2" :class="index < steps.length - 1 ? 'flex-1' : ''">
                                <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-semibold flex-shrink-0 transition-colors"
                                      :class="index < stepIndex ? 'bg-green-100 text-green-700' : (index === stepIndex ? 'bg-brand-500 text-white' : 'bg-gray-100 text-gray-400')"
                                      x-text="index < stepIndex ? '✓' : index + 1"></span>
                                <span class="hidden sm:inline whitespace-nowrap" :class="index === stepIndex ? 'font-semibold text-gray-800' : 'text-gray-400'" x-text="labels[key]"></span>
                                <span class="flex-1 h-px bg-gray-200" x-show="index < steps.length - 1"></span>
                            </li>
                        </template>
                    </ol>

                    {{-- ===== Étape 1 : identification (catégorie et numéro) ===== --}}
                    <div data-form-step="id" x-show="step === 'id'" class="space-y-6">
                    {{-- Catégorie --}}
                    <div>
                        <x-input-label value="Catégorie *" />
                        <div class="grid gap-3 mt-1" style="grid-template-columns: repeat({{ $categories->count() }}, minmax(0, 1fr))">
                            @foreach ($categories as $category)
                                <label class="cursor-pointer p-4 rounded-xl border-2 border-gray-200 hover:border-brand-400 transition-all text-center has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50">
                                    <input type="radio" name="category" value="{{ $category->value }}" class="sr-only" x-model="category"
                                           @checked($selectedCategory === $category->value) @disabled($fromMine) required>
                                    <x-lucide :name="$category->icon()" class="w-7 h-7 mx-auto mb-2 text-gray-600" />
                                    <span class="text-sm font-medium text-gray-700">{{ $category->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                        @if ($fromMine)
                            <input type="hidden" name="category" value="{{ $fromMine->category->value }}">
                        @endif
                        <x-input-error :messages="$errors->get('category')" class="mt-2" />
                    </div>

                    {{-- Pièce d'identité : type et numéro --}}
                    <div x-show="isIdDocument" x-cloak class="grid md:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="id_document_type" value="Type de pièce *" />
                            <select id="id_document_type" name="id_document_type" class="{{ $inputClass }}" required :disabled="! isIdDocument"
                                    x-ref="documentType" @change="checkNumber()">
                                <option value="">Sélectionner</option>
                                @foreach (IdDocumentType::cases() as $documentType)
                                    <option value="{{ $documentType->value }}" @selected(old('id_document_type') === $documentType->value)>{{ $documentType->label() }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('id_document_type')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="document_number" value="Numéro de la pièce *" />
                            <input id="document_number" type="text" name="identifier" value="{{ old('identifier') }}" required maxlength="20" autocomplete="off"
                                   class="{{ $inputClass }} uppercase" placeholder="Ex : B123456789" :disabled="! isIdDocument"
                                   x-ref="documentNumber" @change="checkNumber()">
                            <p class="text-sm text-red-600 mt-2" x-show="numberError && isIdDocument" x-text="numberError" data-number-error></p>
                            <x-input-error :messages="$errors->get('identifier')" class="mt-2" />
                        </div>
                    </div>

                    {{-- Téléphone / ordinateur : numéro --}}
                    <div x-show="! isIdDocument">
                        <div>
                            <label for="identifier" class="block font-medium text-sm text-gray-700">
                                <span x-text="category && fields[category] ? fields[category].label : 'IMEI / adresse MAC'"></span> *
                            </label>
                            {{-- Toujours obligatoire : vérification, rapprochement et restitution reposent sur ce numéro --}}
                            <input id="identifier" type="text" name="identifier" value="{{ old('identifier', $source?->identifier) }}" required
                                   @readonly($fromMine) maxlength="64" autocomplete="off"
                                   @class([$inputClass, 'bg-gray-50 text-gray-500' => $fromMine])
                                   :placeholder="category && fields[category] ? fields[category].placeholder : 'Choisissez d\'abord une catégorie'"
                                   :disabled="isIdDocument" x-ref="identifier"
                                   @if ($type === DeclarationType::Lost && ! $fromMine && ! $isAuthority)
                                       @change="lookupMine($event.target.value); checkNumber()"
                                   @elseif ($checksNumber)
                                       @change="checkNumber()"
                                   @endif>
                            <p class="text-xs text-gray-400 mt-1.5" x-show="category && fields[category] && fields[category].hint" x-text="category && fields[category] ? fields[category].hint : ''"></p>
                            <p class="text-sm text-red-600 mt-2" x-show="numberError && ! isIdDocument" x-text="numberError" data-number-error></p>
                            <x-input-error :messages="$errors->get('identifier')" class="mt-2" />

                            {{-- Perte : ce numéro correspond à une de mes fiches "C'est à moi" --}}
                            <template x-if="mineMatch">
                                <div class="mt-3 flex flex-col sm:flex-row sm:items-center gap-3 p-4 rounded-xl bg-blue-50 border border-blue-100 text-sm text-blue-800">
                                    <x-lucide name="badge-check" class="w-5 h-5 flex-shrink-0 text-blue-600" />
                                    <p class="flex-1">Ce numéro correspond à <strong x-text="mineMatch.title"></strong>, enregistré dans C'est à moi.</p>
                                    <a :href="@js(space_route('declare', ['type' => 'lost', 'from' => request('from')])) + '&from_mine=' + mineMatch.id"
                                       class="px-4 py-2 rounded-lg bg-gradient-to-br from-brand-500 to-brand-600 text-white text-xs font-semibold text-center whitespace-nowrap">
                                        Utiliser ses informations
                                    </a>
                                </div>
                            </template>

                            {{-- Numéro déjà revendiqué par un autre compte (section 8) : vérifier, écrire à l'autre, ou s'adresser aux autorités --}}
                            <template x-if="conflict && conflict.blocking">
                                <div class="mt-3 rounded-xl bg-red-50 border border-red-200 p-4 text-sm" data-number-conflict role="alert">
                                    <p class="font-semibold text-red-800 flex items-start gap-2">
                                        <x-lucide name="triangle-alert" class="w-5 h-5 flex-shrink-0 text-red-600" />
                                        <span x-text="conflict.state === 'lost'
                                            ? 'Ce numéro est déclaré perdu ou volé par un autre utilisateur.'
                                            : 'Cet appareil est déjà enregistré comme la propriété d\'un autre utilisateur.'"></span>
                                    </p>
                                    <ol class="mt-3 space-y-3 text-red-900">
                                        <li class="flex gap-2">
                                            <span class="font-semibold">1.</span>
                                            <span><strong>Vérifiez votre numéro</strong> : une erreur sur un seul chiffre suffit. Corrigez-le ci-dessus si besoin.</span>
                                        </li>
                                        <li class="flex gap-2">
                                            <span class="font-semibold">2.</span>
                                            <div class="flex-1 min-w-0">
                                                <span x-text="conflict.state === 'lost'
                                                    ? 'Si vous avez cet appareil en main, prévenez son propriétaire :'
                                                    : 'S\'il est exact, écrivez à cette personne pour lui signaler que cet appareil est le vôtre :'"></span>
                                                {{-- Champs du formulaire « conflict-contact », placé hors de celui de la déclaration --}}
                                                <textarea name="message" form="conflict-contact" rows="3" minlength="10" maxlength="2000" required
                                                          class="block mt-2 w-full border-red-200 rounded-xl shadow-sm focus:border-red-400 focus:ring-red-400 text-sm resize-none text-gray-800"
                                                          placeholder="Votre message (vos coordonnées ne lui sont pas communiquées)..."></textarea>
                                                <button type="submit" form="conflict-contact" data-conflict-contact
                                                        class="mt-2 px-4 py-2 rounded-xl bg-white border border-red-200 text-red-700 text-sm font-semibold inline-flex items-center gap-1.5 hover:bg-red-100">
                                                    <x-lucide name="message-circle" class="w-4 h-4" />
                                                    <span x-text="conflict.state === 'lost' ? 'Prévenir son propriétaire' : 'Écrire au propriétaire'"></span>
                                                </button>
                                            </div>
                                        </li>
                                        @if ($isMine)
                                            {{-- Achat d'occasion : le vendeur cède sa fiche (section 5 bis) --}}
                                            <li class="flex gap-2" x-show="conflict.state !== 'lost'" data-ask-transfer>
                                                <span class="font-semibold">3.</span>
                                                <span>Vous l'avez <strong>acheté ou reçu</strong> ? Demandez au vendeur de vous le céder depuis GesKa : sur sa fiche, « J'ai cédé cet objet ». Vous n'aurez plus qu'à accepter.</span>
                                            </li>
                                        @endif
                                        <li class="flex gap-2" x-show="conflict.state !== 'lost'">
                                            <span class="font-semibold">{{ $isMine ? '4.' : '3.' }}</span>
                                            <span>Si cet appareil est bien le vôtre, <strong>adressez-vous à la police ou à la gendarmerie</strong> avec votre preuve d'achat : elles seules peuvent établir à qui il appartient.</span>
                                        </li>
                                    </ol>
                                    <p class="mt-3 text-xs text-red-700">La déclaration ne peut pas être {{ $isMine ? 'enregistrée' : 'publiée' }} avec ce numéro.</p>
                                </div>
                            </template>

                            {{-- Autorité : son signalement officiel retirera la fiche du détenteur --}}
                            <template x-if="conflict && ! conflict.blocking">
                                <div class="mt-3 flex items-start gap-3 rounded-xl bg-indigo-50 border border-indigo-200 p-4 text-sm text-indigo-900" data-number-conflict="authority">
                                    <x-lucide name="shield-alert" class="w-5 h-5 flex-shrink-0 text-indigo-600" />
                                    <p>
                                        Cet appareil est enregistré dans « C'est à moi » par <strong x-text="conflict.owner"></strong>.
                                        En publiant ce signalement, sa fiche sera retirée de ses objets et il sera invité à se présenter à votre service.
                                    </p>
                                </div>
                            </template>
                        </div>
                    </div>
                    </div>

                    {{-- ===== Étape 2 : description (marque, modèle, description, photo) — pas pour une pièce d'identité ===== --}}
                    <div data-form-step="details" x-show="step === 'details'" x-cloak>
                        <div class="grid md:grid-cols-2 gap-6">
                            <div>
                                <x-input-label for="brand" value="Marque *" />
                                <input id="brand" type="text" name="brand" value="{{ old('brand', $source?->brand) }}" required maxlength="60" autocomplete="off"
                                       :list="'brands-' + category" @readonly($fromMine)
                                       @class([$inputClass, 'bg-gray-50 text-gray-500' => $fromMine])
                                       :placeholder="category === 'computer' ? 'Ex : Dell, HP, Lenovo' : 'Ex : Apple, Tecno, Samsung'" :disabled="isIdDocument">
                                @foreach (config('geska.brands') as $brandCategory => $brands)
                                    <datalist id="brands-{{ $brandCategory }}">
                                        @foreach ($brands as $brand)
                                            <option value="{{ $brand }}"></option>
                                        @endforeach
                                    </datalist>
                                @endforeach
                                <x-input-error :messages="$errors->get('brand')" class="mt-2" />
                            </div>
                            <div>
                                <label for="model" class="block font-medium text-sm text-gray-700">
                                    Modèle{{ $type === DeclarationType::Found ? '' : ' *' }}
                                    @if ($type === DeclarationType::Found) <span class="text-gray-400 font-normal">(optionnel)</span> @endif
                                </label>
                                <input id="model" type="text" name="model" value="{{ old('model', $source?->model) }}" @required($type !== DeclarationType::Found) maxlength="100" autocomplete="off"
                                       @readonly($fromMine)
                                       @class([$inputClass, 'bg-gray-50 text-gray-500' => $fromMine])
                                       :placeholder="category === 'computer' ? 'Ex : Latitude E7470' : 'Ex : iPhone 14 Pro, Spark 10'" :disabled="isIdDocument">
                                <x-input-error :messages="$errors->get('model')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    {{-- ===== Étape 3 : date, ville, lieu (pas pour "C'est à moi") ===== --}}
                    @unless ($isMine)
                        <div data-form-step="where" x-show="step === 'where'" x-cloak class="space-y-6">
                        <div class="grid md:grid-cols-2 gap-6">
                            <div>
                                <x-input-label for="event_date" :value="$type === DeclarationType::Lost ? 'Date de la perte *' : 'Date de la découverte *'" />
                                <input id="event_date" type="date" name="event_date" value="{{ old('event_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="{{ $inputClass }}">
                                <x-input-error :messages="$errors->get('event_date')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="city" value="Ville *" />
                                <select id="city" name="city" required class="{{ $inputClass }}">
                                    <option value="">Sélectionner</option>
                                    @foreach (config('geska.cities') as $city)
                                        <option value="{{ $city }}" @selected(old('city', auth()->user()->city) === $city)>{{ $city }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('city')" class="mt-2" />
                            </div>
                        </div>
                        <div>
                            <label for="location" class="block font-medium text-sm text-gray-700">
                                <span x-show="! isIdDocument">Lieu précis *</span>
                                <span x-show="isIdDocument" x-cloak>{{ $type === DeclarationType::Found ? 'Lieu où le propriétaire peut la récupérer *' : "Lieu où vous l'avez égarée *" }}</span>
                            </label>
                            <input id="location" type="text" name="location" value="{{ old('location') }}" required maxlength="190" class="{{ $inputClass }}" placeholder="Ex : Grand Marché de Sankaryaré">
                            <x-input-error :messages="$errors->get('location')" class="mt-2" />
                        </div>
                        </div>
                    @endunless

                    {{-- Étape 2, suite : description et photo --}}
                    <div data-form-step="details" x-show="step === 'details'" x-cloak class="space-y-6">
                        <div>
                            <x-input-label for="description" :value="$isMine ? 'Description / preuve de possession' : 'Description détaillée *'" />
                            <textarea id="description" name="description" rows="4" maxlength="2000" @required(! $isMine) :disabled="isIdDocument"
                                      class="{{ $inputClass }} resize-none"
                                      placeholder="{{ $isMine ? "Décrivez l'objet, la date d'achat, tout élément qui prouve que vous en êtes le propriétaire..." : 'Couleur, signes distinctifs, état...' }}">{{ old('description', $source?->description) }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label :value="$isMine ? 'Preuve de possession (photo) *' : 'Photo de l\'objet (optionnel)'" />
                            @if ($isMine)
                                <p class="text-xs text-gray-400 mt-1">Facture, capture d'écran d'achat, ou photo de l'objet en votre possession — obligatoire.</p>
                            @endif
                            <div class="flex items-center gap-4 mt-2">
                                <label for="photo" class="cursor-pointer px-4 py-3 rounded-xl border border-dashed border-gray-300 hover:border-brand-400 transition-all flex items-center gap-2 text-gray-600">
                                    <x-lucide name="image-plus" class="w-5 h-5" /> Choisir une photo
                                </label>
                                <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only"
                                       @required($isMine) :disabled="isIdDocument" @change="previewPhoto($event)">
                                <img x-show="photoPreview" :src="photoPreview" alt="" class="w-16 h-16 rounded-xl object-cover border border-gray-200" style="display: none">
                            </div>
                            <p class="text-sm text-red-600 mt-2" x-show="photoMissing" x-cloak>Ajoutez la photo de preuve de possession pour continuer.</p>
                            <x-input-error :messages="$errors->get('photo')" class="mt-2" />
                        </div>
                    </div>

                    {{-- Coordonnées : toujours celles du compte, jamais saisies ici --}}
                    <p class="text-sm text-gray-500 flex items-start gap-2" x-show="isLast" x-cloak>
                        <x-lucide name="info" class="w-4 h-4 mt-0.5 flex-shrink-0 text-gray-400" />
                        <span>Vos coordonnées (nom, téléphone, email) sont reprises de votre compte.</span>
                    </p>
                    <x-input-error :messages="$errors->get('from_mine_id')" />
                    <x-input-error :messages="$errors->get('from_lost_id')" />

                    {{-- Annuler / Précédent · Suivant / Publier (à la dernière étape seulement) --}}
                    <div class="flex flex-col-reverse sm:flex-row gap-3 pt-2">
                        <a href="{{ route($cancelRoute) }}" x-show="stepIndex === 0"
                           class="flex-1 py-3 rounded-xl border border-gray-300 text-gray-600 font-semibold hover:bg-gray-50 transition-colors text-center">
                            Annuler
                        </a>
                        <button type="button" @click="prev()" x-show="stepIndex > 0" x-cloak data-prev
                                class="flex-1 py-3 rounded-xl border border-gray-300 text-gray-600 font-semibold hover:bg-gray-50 transition-colors inline-flex items-center justify-center gap-1.5">
                            <x-lucide name="chevron-left" class="w-4 h-4" /> Précédent
                        </button>
                        <button type="button" @click="next()" x-show="! isLast" :disabled="checking || blocked" data-next
                                class="flex-1 py-3 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold inline-flex items-center justify-center gap-1.5 hover:shadow-lg hover:shadow-brand-500/30 transition disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:shadow-none">
                            <span x-text="checking ? 'Vérification du numéro...' : 'Suivant'">Suivant</span> <x-lucide name="chevron-right" class="w-4 h-4" />
                        </button>
                        <x-primary-button class="flex-1 disabled:opacity-50 disabled:cursor-not-allowed" x-show="isLast" x-cloak ::disabled="blocked" data-submit>
                            <x-lucide :name="$isMine ? 'badge-check' : 'send'" class="w-4 h-4" />
                            {{ $isMine ? 'Enregistrer ma propriété' : 'Publier la déclaration' }}
                        </x-primary-button>
                    </div>
                </form>

                {{-- Message à la personne qui a déjà déclaré ce numéro : ouvre une conversation (section 9) --}}
                @if ($checksNumber)
                    <form id="conflict-contact" method="POST" :action="conflict ? contactAction.replace('__ID__', conflict.id) : '#'">
                        @csrf
                    </form>
                    <x-input-error :messages="$errors->getBag('contact')->all()" class="mt-4" />
                @endif
            </div>
        @endif
    </div>
</x-space-layout>
