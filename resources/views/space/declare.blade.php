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
                 }">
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

                <form method="POST" action="{{ space_route('declare.store') }}" enctype="multipart/form-data" class="space-y-6"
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
                            <select id="id_document_type" name="id_document_type" class="{{ $inputClass }}" required :disabled="! isIdDocument">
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
                                   class="{{ $inputClass }} uppercase" placeholder="Ex : B123456789" :disabled="! isIdDocument">
                            <x-input-error :messages="$errors->get('identifier')" class="mt-2" />
                        </div>
                    </div>

                    {{-- Téléphone / ordinateur : numéro, puis marque et modèle --}}
                    <div x-show="! isIdDocument" class="space-y-6">
                        <div>
                            <label for="identifier" class="block font-medium text-sm text-gray-700">
                                <span x-text="category && fields[category] ? fields[category].label : 'IMEI / adresse MAC'"></span>{{ $isMine ? ' *' : '' }}
                                @unless ($isMine) <span class="text-gray-400 font-normal">(optionnel)</span> @endunless
                            </label>
                            <input id="identifier" type="text" name="identifier" value="{{ old('identifier', $source?->identifier) }}" @required($isMine)
                                   @readonly($fromMine) maxlength="64" autocomplete="off"
                                   @class([$inputClass, 'bg-gray-50 text-gray-500' => $fromMine])
                                   :placeholder="category && fields[category] ? fields[category].placeholder : 'Choisissez d\'abord une catégorie'"
                                   :disabled="isIdDocument"
                                   @if ($type === DeclarationType::Lost && ! $fromMine && ! $isAuthority) @change="lookupMine($event.target.value)" @endif>
                            <p class="text-xs text-gray-400 mt-1.5" x-show="category && fields[category] && fields[category].hint" x-text="category && fields[category] ? fields[category].hint : ''"></p>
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
                        </div>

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

                    {{-- Date, ville, lieu (pas pour "C'est à moi") --}}
                    @unless ($isMine)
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
                    @endunless

                    {{-- Description et photo (pas pour une pièce d'identité) --}}
                    <div x-show="! isIdDocument" class="space-y-6">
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
                            <x-input-error :messages="$errors->get('photo')" class="mt-2" />
                        </div>
                    </div>

                    {{-- Coordonnées : toujours celles du compte, jamais saisies ici --}}
                    <p class="text-sm text-gray-500 flex items-start gap-2">
                        <x-lucide name="info" class="w-4 h-4 mt-0.5 flex-shrink-0 text-gray-400" />
                        <span>Vos coordonnées (nom, téléphone, email) sont reprises de votre compte.</span>
                    </p>
                    <x-input-error :messages="$errors->get('from_mine_id')" />
                    <x-input-error :messages="$errors->get('from_lost_id')" />

                    <div class="flex flex-col-reverse sm:flex-row gap-3 pt-2">
                        <a href="{{ route($cancelRoute) }}" class="flex-1 py-3 rounded-xl border border-gray-300 text-gray-600 font-semibold hover:bg-gray-50 transition-colors text-center">
                            Annuler
                        </a>
                        <x-primary-button class="flex-1">
                            <x-lucide :name="$isMine ? 'badge-check' : 'send'" class="w-4 h-4" />
                            {{ $isMine ? 'Enregistrer ma propriété' : 'Publier la déclaration' }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-space-layout>
