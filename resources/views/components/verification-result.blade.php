{{--
    Résultat d'une vérification de numéro (App\Services\VerificationResult ;
    docs/regles-et-parcours.md, sections 8 et 9) :
    - objet de quelqu'un d'autre : « Laisser un message » (relayé par GesKa ; un
      visiteur donne son nom et son email) et invitation à déclarer l'objet ;
    - objet déclaré trouvé mais enregistré par un autre compte : avertissement orange, et
      le message va à ce propriétaire, pas à celui qui dit l'avoir trouvé ;
    - nom du déclarant : pour un utilisateur connecté seulement, jamais pour un visiteur ;
    - autorité : le détail passe par le slot (x-verification-details).
--}}
@props(['result'])

@php
    $style = $result->classes();
    $d = $result->contactDeclaration(); // destinataire du message
    $toFinder = $result->isFound() && ! $result->hasRegisteredOwner();
    $user = auth()->user();
    $contactErrors = $errors->getBag('contact');
    $reopen = $d && $contactErrors->any() && (int) old('declaration_id') === $d->id;
@endphp

<div {{ $attributes->class(['rounded-xl p-5 border flex items-start gap-4', $style['box']]) }}
     data-verification="{{ $result->outcome->value }}" @if ($result->isFound()) data-found @endif @if ($result->hasRegisteredOwner()) data-registered-owner @endif
     x-data="{ messageOpen: @js($reopen) }">
    <div class="w-12 h-12 rounded-full flex items-center justify-center flex-shrink-0 {{ $style['badge'] }}">
        <x-lucide :name="$result->icon()" :class="'w-6 h-6 '.$style['icon']" />
    </div>
    <div class="min-w-0 flex-1">
        <p class="font-bold {{ $style['title'] }}">{{ $result->title() }}</p>
        <p class="text-sm text-gray-600 mt-1">{{ $result->message() }}</p>
        {{ $slot }}

        @if ($result->canLeaveMessage())
            {{-- Nom du déclarant : utilisateur connecté uniquement --}}
            @if ($user)
                <p class="text-sm text-gray-600 mt-2" data-declarant-name>
                    {{ $toFinder ? 'Trouvé par' : ($result->hasRegisteredOwner() ? 'Propriétaire enregistré :' : 'Déclaré par') }} <strong>{{ $d->user->name }}</strong>
                </p>
            @endif

            {{-- Appel à écrire au déclarant, mis en avant : c'est ce qui permet au propriétaire de retrouver son objet --}}
            <div class="mt-4 rounded-xl bg-white border border-gray-200 shadow-sm p-4" data-contact-callout>
                <p class="font-semibold text-gray-800">
                    {{ match (true) {
                        $toFinder => 'Cet objet est le vôtre ?',
                        $result->hasRegisteredOwner() || $d->type === \App\Enums\DeclarationType::Lost => 'Vous avez cet objet en main, ou on vous le propose à la vente ?',
                        default => 'Vous avez cet objet en main ?',
                    } }}
                </p>
                <p class="text-sm text-gray-600 mt-1">
                    {{ $toFinder
                        ? "Écrivez à la personne qui l'a trouvé pour convenir d'une remise."
                        : 'Prévenez son propriétaire : un message suffit, et vos coordonnées ne sont pas affichées publiquement.' }}
                </p>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 mt-3">
                    <button type="button" @click="messageOpen = true" data-leave-message
                            class="px-5 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center gap-1.5 hover:shadow-lg hover:shadow-brand-500/30 transition">
                        <x-lucide name="message-circle" class="w-4 h-4" /> {{ $toFinder ? "Écrire à la personne qui l'a trouvé" : 'Prévenir son propriétaire' }}
                    </button>
                    {{-- Déclarer l'objet : il sera rapproché de cette déclaration --}}
                    @if (! $result->hasRegisteredOwner() && (! $user || $user->isCitizen()))
                        <a href="{{ route('citizen.declare', ['type' => $result->isFound() ? 'lost' : 'found']) }}" data-declare-link
                           class="text-sm font-medium text-brand-700 hover:underline">
                            {{ $result->isFound() ? "C'est le vôtre ? " : "Vous l'avez trouvé ? " }}{{ $user ? 'Déclarez-le' : 'Connectez-vous pour le déclarer' }}
                        </a>
                    @endif
                </div>
            </div>

            {{-- Fenêtre « Laisser un message » : ouvre une conversation sur GesKa (section 9) --}}
            <div x-show="messageOpen" x-transition.opacity style="display: none" @keydown.escape.window="messageOpen = false"
                 class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-gray-900/60" @click.self="messageOpen = false" role="dialog" aria-modal="true">
                <form method="POST" action="{{ route('declarations.contact', $d) }}" class="bg-white rounded-2xl shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto text-left">
                    @csrf
                    <input type="hidden" name="declaration_id" value="{{ $d->id }}">
                    <div class="p-6 border-b border-gray-100 flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-bold text-gray-800">{{ $toFinder ? "Écrire à la personne qui l'a trouvé" : 'Écrire au déclarant' }}</h2>
                            <p class="text-sm text-gray-500 mt-0.5">Au sujet de « {{ $d->title }} »</p>
                        </div>
                        <button type="button" @click="messageOpen = false" class="p-2 rounded-lg text-gray-400 hover:bg-gray-100" aria-label="Fermer">
                            <x-lucide name="x" class="w-5 h-5" />
                        </button>
                    </div>
                    <div class="p-6 space-y-4">
                        @guest
                            <div>
                                <x-input-label for="sender_name" value="Votre nom *" />
                                <x-text-input id="sender_name" name="sender_name" class="block mt-1 w-full" :value="old('sender_name')" required maxlength="150" />
                                <x-input-error :messages="$contactErrors->get('sender_name')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="sender_email" value="Votre email *" />
                                <x-text-input id="sender_email" type="email" name="sender_email" class="block mt-1 w-full" :value="old('sender_email')" required maxlength="190" />
                                <x-input-error :messages="$contactErrors->get('sender_email')" class="mt-2" />
                            </div>
                        @else
                            <p class="text-sm text-gray-500">La réponse arrivera dans votre <strong>boîte de réception</strong> GesKa.</p>
                        @endguest
                        <div>
                            <x-input-label for="message" value="Votre message *" />
                            <textarea id="message" name="message" rows="5" minlength="10" maxlength="2000" required
                                      class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 resize-none text-sm"
                                      placeholder="{{ $toFinder ? "Décrivez ce qui prouve que c'est le vôtre (couleur, coque, contenu...)." : 'Ex : on me propose cet appareil à la vente au marché...' }}">{{ old('message') }}</textarea>
                            <x-input-error :messages="$contactErrors->get('message')" class="mt-2" />
                        </div>
                        <p class="text-xs text-gray-500 bg-gray-50 rounded-xl p-3 flex items-start gap-2">
                            <x-lucide name="shield" class="w-4 h-4 flex-shrink-0 text-gray-400" />
                            <span>Votre message est transmis par GesKa et la conversation s'y poursuit : ni vous ni le déclarant ne voyez l'email de l'autre.{{ $user ? '' : ' Sa réponse vous sera relayée par email.' }}</span>
                        </p>
                    </div>
                    <div class="px-6 pb-6 flex gap-3">
                        <button type="button" @click="messageOpen = false" class="flex-1 py-2.5 rounded-xl border border-gray-200 text-gray-600 font-medium hover:bg-gray-50">Annuler</button>
                        <button type="submit" class="flex-1 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold inline-flex items-center justify-center gap-2">
                            <x-lucide name="send" class="w-4 h-4" /> Envoyer
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>
