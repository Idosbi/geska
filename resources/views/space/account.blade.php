{{--
    Gérer mon compte (docs/regles-et-parcours.md, section 11) : quatre blocs
    indépendants, chacun confirmé avant l'envoi et avec ses propres erreurs.
--}}
@use('App\Enums\NotifyChannel')

@php
    $isAuthority = $user->isAuthority();
    $card = 'bg-white rounded-2xl shadow-lg p-6 md:p-8';
    $input = 'block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500';
@endphp

<x-space-layout title="Gérer mon compte" active="settings">
    <div class="max-w-2xl space-y-6">
        <a href="{{ space_route('settings') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
            <x-lucide name="chevron-left" class="w-4 h-4" /> Paramètres
        </a>

        {{-- Autorité : identité du service (lecture seule, modifiable par l'admin) et logo --}}
        @if ($isAuthority)
            <section class="{{ $card }}" data-service>
                <h2 class="text-lg font-bold text-gray-800 mb-1 flex items-center gap-2"><x-lucide name="shield-check" class="w-5 h-5 text-brand-600" /> Mon service</h2>
                <p class="text-gray-500 text-sm mb-6">Ces informations apparaissent sur vos signalements officiels.</p>

                <div class="flex flex-col sm:flex-row sm:items-center gap-6">
                    <div class="flex flex-col items-center gap-3">
                        <x-avatar :user="$user" class="w-24 h-24 text-2xl" />
                        <form method="POST" action="{{ route('authority.account.logo') }}" enctype="multipart/form-data" x-data>
                            @csrf
                            <label for="logo" class="cursor-pointer text-sm font-medium text-brand-600 hover:underline">Changer le logo</label>
                            <input id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="sr-only"
                                   @change="$store.confirm.submit($el.form, { title: 'Utiliser ce logo ?', message: 'Il remplacera le logo actuel du service.', confirmLabel: 'Enregistrer le logo' })">
                        </form>
                    </div>
                    <dl class="flex-1 divide-y divide-gray-100 text-sm">
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-gray-500">Nom du service</dt>
                            <dd class="font-medium text-gray-800 text-right">{{ $user->authority_name }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-gray-500">Code</dt>
                            <dd class="font-mono text-gray-800 text-right">{{ $user->authority_code }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-gray-500">Ville</dt>
                            <dd class="font-medium text-gray-800 text-right">{{ $user->city }}</dd>
                        </div>
                    </dl>
                </div>
                <x-input-error :messages="$errors->updateLogo->get('logo')" class="mt-3" />
                <p class="mt-4 text-xs text-gray-500 flex items-start gap-1.5">
                    <x-lucide name="info" class="w-4 h-4 flex-shrink-0 text-gray-400" />
                    <span>Pour modifier le nom, le code ou la ville du service, <a href="{{ space_route('help') }}" class="text-brand-600 hover:underline">contactez l'équipe GesKa</a> :
                        ils garantissent l'identité officielle de vos signalements.</span>
                </p>
            </section>
        @endif

        {{-- Adresse email --}}
        <section class="{{ $card }}">
            <h2 class="text-lg font-bold text-gray-800 mb-1 flex items-center gap-2"><x-lucide name="mail" class="w-5 h-5 text-brand-600" /> Adresse email</h2>
            <p class="text-gray-500 text-sm mb-6">Elle vous sert à vous connecter. Votre mot de passe est demandé pour la changer.</p>
            <form method="POST" action="{{ space_route('account.email') }}" class="space-y-4"
                  x-data @submit.prevent="$store.confirm.submit($el, {
                      title: 'Changer votre adresse email ?',
                      message: 'Vous vous connecterez désormais avec ' + $el.email.value + '.',
                      confirmLabel: 'Changer l\'email',
                  })">
                @csrf
                @method('PATCH')
                <div>
                    <x-input-label for="email" value="Nouvelle adresse email" />
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="{{ $input }}" autocomplete="email">
                    <x-input-error :messages="$errors->updateEmail->get('email')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="email_current_password" value="Mot de passe actuel" />
                    <input id="email_current_password" type="password" name="current_password" required class="{{ $input }}" autocomplete="current-password">
                    <x-input-error :messages="$errors->updateEmail->get('current_password')" class="mt-2" />
                </div>
                <x-primary-button><x-lucide name="save" class="w-4 h-4" /> Changer l'email</x-primary-button>
            </form>
        </section>

        {{-- Téléphone --}}
        <section class="{{ $card }}">
            <h2 class="text-lg font-bold text-gray-800 mb-1 flex items-center gap-2"><x-lucide name="phone" class="w-5 h-5 text-brand-600" /> {{ $isAuthority ? 'Téléphone du service' : 'Numéro de téléphone' }}</h2>
            <p class="text-gray-500 text-sm mb-6">
                {{ $isAuthority
                    ? "Communiqué à l'autre partie pendant une restitution. Il ne sert pas à se connecter (connexion par email)."
                    : 'Il vous sert aussi à vous connecter, et à être joint pendant une restitution.' }}
            </p>
            <form method="POST" action="{{ space_route('account.phone') }}" class="space-y-4"
                  x-data @submit.prevent="$store.confirm.submit($el, {
                      title: 'Changer votre numéro ?',
                      message: $el.phone.value + ($el.querySelector('[type=checkbox][name=phone_is_whatsapp]').checked ? ' (WhatsApp)' : '') + ' deviendra votre numéro de contact.',
                      confirmLabel: 'Enregistrer le numéro',
                  })">
                @csrf
                @method('PATCH')
                <div>
                    <x-input-label for="phone" value="Téléphone" />
                    <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" @required(! $isAuthority) class="{{ $input }}" placeholder="70 00 00 00" autocomplete="tel">
                    <input type="hidden" name="phone_is_whatsapp" value="0">
                    <label class="inline-flex items-center gap-2 mt-2 text-sm text-gray-600">
                        <input type="checkbox" name="phone_is_whatsapp" value="1" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500" @checked(old('phone_is_whatsapp', $user->phone_is_whatsapp))>
                        Ce numéro est sur WhatsApp
                    </label>
                    <x-input-error :messages="$errors->updatePhone->get('phone')" class="mt-2" />
                </div>
                <x-primary-button><x-lucide name="save" class="w-4 h-4" /> Enregistrer le numéro</x-primary-button>
            </form>
        </section>

        {{-- Canal de notification --}}
        <section class="{{ $card }}">
            <h2 class="text-lg font-bold text-gray-800 mb-1 flex items-center gap-2"><x-lucide name="bell-ring" class="w-5 h-5 text-brand-600" /> Recevoir mes notifications par</h2>
            <p class="text-gray-500 text-sm mb-6">Pour être prévenu hors du site (objet retrouvé, restitution...). Les notifications restent toujours visibles dans la cloche.</p>
            <form method="POST" action="{{ space_route('account.channel') }}" class="space-y-4"
                  x-data @submit.prevent="$store.confirm.submit($el, {
                      title: 'Recevoir vos notifications par ' + ($el.querySelector('[name=notify_channel]:checked').value === 'whatsapp' ? 'WhatsApp' : 'email') + ' ?',
                      message: 'Les notifications sur vos objets vous seront envoyées par ce moyen.',
                      confirmLabel: 'Enregistrer ce choix',
                  })">
                @csrf
                @method('PATCH')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="cursor-pointer flex items-center gap-3 p-4 rounded-xl border-2 border-gray-200 hover:border-brand-400 has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50">
                        <input type="radio" name="notify_channel" value="email" class="sr-only" @checked($user->notify_channel === NotifyChannel::Email)>
                        <x-lucide name="mail" class="w-5 h-5 text-gray-600" />
                        <span class="min-w-0">
                            <span class="block font-semibold text-gray-800">Email</span>
                            <span class="block text-xs text-gray-500 truncate">{{ $user->email }}</span>
                        </span>
                    </label>
                    <label @class(['flex items-center gap-3 p-4 rounded-xl border-2 border-gray-200 has-[:checked]:border-brand-400 has-[:checked]:bg-brand-50',
                                   'cursor-pointer hover:border-brand-400' => $user->canUseWhatsapp(),
                                   'opacity-50 cursor-not-allowed' => ! $user->canUseWhatsapp()])>
                        <input type="radio" name="notify_channel" value="whatsapp" class="sr-only"
                               @checked($user->notify_channel === NotifyChannel::Whatsapp) @disabled(! $user->canUseWhatsapp())>
                        <x-lucide name="message-circle" class="w-5 h-5 text-gray-600" />
                        <span>
                            <span class="block font-semibold text-gray-800">WhatsApp</span>
                            <span class="block text-xs text-gray-500">{{ $user->canUseWhatsapp() ? $user->phone : 'Déclarez un numéro WhatsApp ci-dessus' }}</span>
                        </span>
                    </label>
                </div>
                <x-input-error :messages="$errors->updateChannel->get('notify_channel')" />
                <x-primary-button><x-lucide name="save" class="w-4 h-4" /> Enregistrer ce choix</x-primary-button>
            </form>
        </section>

        {{-- Mot de passe (Auth\PasswordController) --}}
        <section class="{{ $card }}">
            <h2 class="text-lg font-bold text-gray-800 mb-1 flex items-center gap-2"><x-lucide name="key-round" class="w-5 h-5 text-brand-600" /> Mot de passe</h2>
            <p class="text-gray-500 text-sm mb-6">Au moins 8 caractères.</p>
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4"
                  x-data @submit.prevent="$store.confirm.submit($el, {
                      title: 'Changer de mot de passe ?',
                      message: 'Vous devrez utiliser le nouveau mot de passe à votre prochaine connexion.',
                      confirmLabel: 'Changer le mot de passe',
                  })">
                @csrf
                @method('PUT')
                <div>
                    <x-input-label for="password_current" value="Mot de passe actuel" />
                    <input id="password_current" type="password" name="current_password" required class="{{ $input }}" autocomplete="current-password">
                    <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="password" value="Nouveau mot de passe" />
                    <input id="password" type="password" name="password" required minlength="8" class="{{ $input }}" autocomplete="new-password">
                    <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="password_confirmation" value="Confirmer le nouveau mot de passe" />
                    <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" class="{{ $input }}" autocomplete="new-password">
                </div>
                <x-primary-button><x-lucide name="key-round" class="w-4 h-4" /> Mettre à jour le mot de passe</x-primary-button>
            </form>
        </section>
    </div>
</x-space-layout>
