{{--
    Présentation de bienvenue du citoyen (docs/regles-et-parcours.md, section 12), en
    fenêtre par-dessus la vue d'ensemble : 1) déclarer une perte, enregistrer un objet ;
    2) déclarer un objet trouvé, la restitution ; 3) bonne utilisation.
    Précédent / Suivant (ou flèches du clavier), « Passer » (ou Échap) à tout moment.
    Terminée ou passée, elle est mémorisée sur le compte (Citizen\OnboardingController).

    <x-onboarding :user="$user" />            première connexion
    <x-onboarding :user="$user" replay />     revue depuis Aide et support : rien à mémoriser
--}}
@props(['user', 'replay' => false])

@php
    $steps = [
        [
            'label' => 'Vos objets',
            'icon' => 'search',
            'title' => 'Bienvenue, '.$user->first_name.' !',
            'intro' => 'GesKa vous aide à retrouver vos objets et à prouver qu\'ils sont à vous. Voici comment, en trois étapes.',
            'cards' => [
                [
                    'icon' => 'search', 'box' => 'bg-red-100 text-red-600', 'title' => 'Déclarer une perte',
                    'points' => [
                        'Cliquez sur « Nouvelle déclaration », puis « Objet perdu ».',
                        'Indiquez la catégorie, la marque, le modèle, le lieu et la date ; ajoutez le numéro si vous le connaissez.',
                        'GesKa cherche tout seul parmi les objets trouvés et vous prévient dès qu\'un objet correspond.',
                    ],
                ],
                [
                    'icon' => 'badge-check', 'box' => 'bg-blue-100 text-blue-600', 'title' => 'Enregistrer « C\'est à moi »',
                    'points' => [
                        'Enregistrez votre téléphone ou votre ordinateur avec son numéro (IMEI ou adresse MAC) et une photo de preuve.',
                        'Si quelqu\'un vérifie ce numéro avant de l\'acheter, GesKa lui indique que l\'objet a déjà un propriétaire.',
                        'En cas de perte, un clic sur « Je l\'ai perdu » suffit : tout est déjà rempli.',
                    ],
                ],
            ],
        ],
        [
            'label' => 'Objets trouvés',
            'icon' => 'handshake',
            'title' => 'Vous avez trouvé un objet ?',
            'intro' => 'Déclarez-le : son propriétaire le cherche peut-être déjà. Voici comment il lui revient, en toute sécurité.',
            'cards' => [
                [
                    'icon' => 'package-check', 'box' => 'bg-green-100 text-green-600', 'title' => 'Déclarer un objet trouvé',
                    'points' => [
                        'Cliquez sur « Nouvelle déclaration », puis « Objet trouvé ».',
                        'Indiquez où et quand vous l\'avez trouvé, et son numéro s\'il est visible.',
                        'Vos coordonnées restent privées : personne ne voit votre nom, votre téléphone ni votre email.',
                    ],
                ],
                [
                    'icon' => 'handshake', 'box' => 'bg-amber-100 text-amber-600', 'title' => 'La restitution',
                    'points' => [
                        'Le propriétaire reconnaît son objet et clique sur « C\'est mon objet ».',
                        'Vous voyez alors chacun les coordonnées de l\'autre, pour convenir d\'une remise en main propre.',
                        'Le propriétaire confirme avoir récupéré son objet : la restitution est alors terminée, et vous en êtes prévenu.',
                    ],
                ],
            ],
        ],
    ];
    $last = count($steps); // index de la dernière étape (« Bonne utilisation »)
    $labels = [...array_column($steps, 'label'), 'C\'est parti'];
@endphp

<div x-data="{
         open: true,
         step: 0,
         dir: 1,
         last: @js($last),
         replay: @js((bool) $replay),
         go(to) {
             if (to < 0 || to > this.last || to === this.step) return;
             this.dir = to > this.step ? 1 : -1;
             this.step = to;
             this.$refs.body.scrollTop = 0;
         },
         // Terminée ou passée : mémorisé sur le compte, puis tableau de bord (ou la page choisie)
         finish(url = null) {
             if (! this.replay) {
                 fetch(@js(route('citizen.onboarding.done')), {
                     method: 'POST',
                     keepalive: true,
                     headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'X-Requested-With': 'XMLHttpRequest' },
                 }).catch(() => {});
             }
             if (url) { window.location.href = url; return; }
             this.open = false;
             if (this.replay) history.replaceState(null, '', @js(route('citizen.home')));
         },
     }"
     x-show="open" x-transition.opacity.duration.300ms
     @keydown.arrow-right.window="open && go(step + 1)"
     @keydown.arrow-left.window="open && go(step - 1)"
     @keydown.escape.window="open && finish()"
     class="fixed inset-0 z-[80] flex items-center justify-center p-3 sm:p-6 bg-gray-900/70 backdrop-blur-sm"
     role="dialog" aria-modal="true" aria-labelledby="onboarding-title" data-onboarding="{{ $replay ? 'replay' : 'first' }}">

    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-3xl max-h-full flex flex-col overflow-hidden motion-safe:animate-pop">

        {{-- Bandeau : icône flottante de l'étape, « Passer », barre de progression --}}
        <div class="relative bg-gradient-to-br from-brand-500 to-brand-600 px-6 pt-6 pb-10 text-white flex-shrink-0 overflow-hidden">
            <div class="absolute -top-16 -right-10 w-48 h-48 rounded-full bg-white/10" aria-hidden="true"></div>
            <div class="absolute -bottom-20 -left-8 w-40 h-40 rounded-full bg-white/10" aria-hidden="true"></div>

            <div class="relative flex items-center justify-between gap-4">
                <p class="text-sm font-medium text-white/90">
                    Étape <span x-text="step + 1">1</span> sur {{ $last + 1 }} ·
                    <span x-text="@js($labels)[step]">{{ $labels[0] }}</span>
                </p>
                <button type="button" @click="finish()" data-skip
                        class="px-3 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-sm font-medium inline-flex items-center gap-1.5 transition-colors">
                    Passer <x-lucide name="x" class="w-4 h-4" />
                </button>
            </div>

            <div class="relative mt-6 flex justify-center" aria-hidden="true">
                <div class="w-20 h-20 rounded-3xl bg-white text-brand-600 shadow-xl flex items-center justify-center motion-safe:animate-float">
                    @foreach ([...array_column($steps, 'icon'), 'party-popper'] as $i => $icon)
                        <span x-show="step === {{ $i }}" class="motion-safe:animate-pop" @if ($i) style="display: none" @endif>
                            <x-lucide :name="$icon" class="w-10 h-10" />
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="absolute bottom-0 inset-x-0 h-1.5 bg-white/20">
                <div class="h-full bg-white rounded-r-full transition-all duration-500 ease-out" :style="'width: ' + ((step + 1) / (last + 1) * 100) + '%'" style="width: 33%"></div>
            </div>
        </div>

        {{-- Contenu de l'étape : glisse dans le sens de la navigation --}}
        <div x-ref="body" class="flex-1 overflow-y-auto px-5 sm:px-8 py-6">
            @foreach ($steps as $i => $step)
                <section x-show="step === {{ $i }}" data-step="{{ $i }}" @if ($i) style="display: none" @endif
                         :class="dir > 0 ? 'motion-safe:animate-slide-in-right' : 'motion-safe:animate-slide-in-left'">
                    <h2 @if ($i === 0) id="onboarding-title" @endif class="text-2xl font-bold text-gray-800 text-center">{{ $step['title'] }}</h2>
                    <p class="text-gray-500 text-center mt-2 max-w-xl mx-auto">{{ $step['intro'] }}</p>

                    <div class="grid md:grid-cols-2 gap-4 mt-6">
                        @foreach ($step['cards'] as $c => $card)
                            <article class="rounded-2xl border border-gray-100 bg-gray-50 p-5 motion-safe:animate-fade-up" style="animation-delay: {{ 120 + $c * 120 }}ms">
                                <div class="flex items-center gap-3 mb-4">
                                    <span class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0 {{ $card['box'] }}">
                                        <x-lucide :name="$card['icon']" class="w-5 h-5" />
                                    </span>
                                    <h3 class="font-semibold text-gray-800">{{ $card['title'] }}</h3>
                                </div>
                                <ol class="space-y-3">
                                    @foreach ($card['points'] as $n => $point)
                                        <li class="flex gap-3 text-sm text-gray-600 leading-relaxed">
                                            <span class="w-6 h-6 rounded-full bg-white border border-gray-200 text-xs font-semibold text-brand-600 flex items-center justify-center flex-shrink-0">{{ $n + 1 }}</span>
                                            <span>{{ $point }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach

            {{-- Dernière étape : bonne utilisation, et de quoi commencer tout de suite --}}
            <section x-show="step === {{ $last }}" data-step="{{ $last }}" style="display: none" class="text-center"
                     :class="dir > 0 ? 'motion-safe:animate-slide-in-right' : 'motion-safe:animate-slide-in-left'">
                <h2 class="text-2xl font-bold text-gray-800">Vous êtes prêt, {{ $user->first_name }} !</h2>
                <p class="text-gray-500 mt-2 max-w-xl mx-auto">
                    Toute l'équipe GesKa vous souhaite une très bonne expérience. Nous espérons que vous n'aurez jamais à déclarer une perte —
                    et si cela arrive, nous serons là pour vous aider à retrouver votre objet.
                </p>

                <p class="text-sm font-semibold text-gray-400 uppercase tracking-wide mt-8 mb-3">Par où commencer ?</p>
                <div class="grid sm:grid-cols-2 gap-3 text-left">
                    <button type="button" @click="finish(@js(space_route('declare', ['type' => 'mine', 'from' => 'overview'])))" data-start="mine"
                            class="rounded-2xl border border-gray-200 p-4 flex items-center gap-3 text-left hover:border-brand-300 hover:bg-brand-50/50 transition-colors motion-safe:animate-fade-up" style="animation-delay: 120ms">
                        <span class="w-11 h-11 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0"><x-lucide name="badge-check" class="w-5 h-5" /></span>
                        <span class="flex-1 min-w-0">
                            <span class="block font-semibold text-gray-800">Enregistrer un objet</span>
                            <span class="block text-sm text-gray-500">Protégez votre téléphone dès maintenant</span>
                        </span>
                        <x-lucide name="arrow-right" class="w-4 h-4 text-gray-400 flex-shrink-0" />
                    </button>
                    <button type="button" @click="finish(@js(space_route('declare', ['type' => 'lost', 'from' => 'overview'])))" data-start="lost"
                            class="rounded-2xl border border-gray-200 p-4 flex items-center gap-3 text-left hover:border-brand-300 hover:bg-brand-50/50 transition-colors motion-safe:animate-fade-up" style="animation-delay: 240ms">
                        <span class="w-11 h-11 rounded-xl bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0"><x-lucide name="search" class="w-5 h-5" /></span>
                        <span class="flex-1 min-w-0">
                            <span class="block font-semibold text-gray-800">Déclarer une perte</span>
                            <span class="block text-sm text-gray-500">Vous cherchez un objet en ce moment</span>
                        </span>
                        <x-lucide name="arrow-right" class="w-4 h-4 text-gray-400 flex-shrink-0" />
                    </button>
                </div>
                <p class="text-xs text-gray-400 mt-5">Vous pourrez revoir cette présentation à tout moment depuis « Aide et support ».</p>
            </section>
        </div>

        {{-- Navigation : Précédent · points · Suivant --}}
        <div class="flex-shrink-0 border-t border-gray-100 px-5 sm:px-8 py-4 flex items-center justify-between gap-3">
            <button type="button" @click="go(step - 1)" :disabled="step === 0" data-prev
                    class="px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-sm font-medium inline-flex items-center gap-1.5 hover:bg-gray-50 transition disabled:opacity-0 disabled:pointer-events-none">
                <x-lucide name="chevron-left" class="w-4 h-4" /> Précédent
            </button>

            <div class="flex items-center gap-2" role="tablist" aria-label="Étapes de la présentation">
                @foreach ($labels as $i => $label)
                    <button type="button" @click="go({{ $i }})" role="tab" :aria-selected="step === {{ $i }}" aria-label="Étape {{ $i + 1 }} : {{ $label }}"
                            class="h-2.5 rounded-full transition-all duration-300"
                            :class="step === {{ $i }} ? 'w-8 bg-brand-500' : 'w-2.5 bg-gray-300 hover:bg-gray-400'"></button>
                @endforeach
            </div>

            <button type="button" x-show="step < last" @click="go(step + 1)" data-next
                    class="px-5 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center gap-1.5 hover:shadow-lg hover:shadow-brand-500/30 transition">
                Suivant <x-lucide name="chevron-right" class="w-4 h-4" />
            </button>
            <button type="button" x-show="step === last" style="display: none" @click="finish()" data-finish
                    class="px-5 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center gap-1.5 hover:shadow-lg hover:shadow-brand-500/30 transition">
                <span class="hidden sm:inline">Aller à mon tableau de bord</span><span class="sm:hidden">Terminer</span> <x-lucide name="arrow-right" class="w-4 h-4" />
            </button>
        </div>
    </div>
</div>
