{{-- Comptes administrateur : créés uniquement ici (docs/regles-et-parcours.md, section 14) --}}
@php
    $formErrors = $errors->getBag('administrator');
    $inputClass = 'block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm';
@endphp

<x-space-layout title="Administrateurs" active="administrators">
    <div class="grid grid-cols-1 xl:grid-cols-5 gap-6 items-start">
        {{-- Liste --}}
        <section class="xl:col-span-3 space-y-4">
            @foreach ($administrators as $administrator)
                @php $isMe = $administrator->is(auth()->user()); @endphp
                <article class="bg-white rounded-2xl shadow-lg p-5 flex flex-col sm:flex-row sm:items-center gap-4" data-administrator="{{ $administrator->id }}">
                    <div class="w-12 h-12 rounded-xl bg-gray-900 text-white flex items-center justify-center flex-shrink-0">
                        <x-lucide name="lock-keyhole" class="w-6 h-6" />
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-gray-800 break-all">
                            {{ $administrator->email }}
                            @if ($isMe)
                                <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-medium bg-brand-100 text-brand-700">Vous</span>
                            @endif
                        </p>
                        <p class="text-xs text-gray-400 mt-1">
                            Créé le {{ $administrator->created_at->isoFormat('D MMMM YYYY') }} ·
                            @if ($administrator->hasTwoFactor())
                                <span class="text-green-600 font-medium">double authentification active</span>
                            @else
                                <span class="text-amber-600 font-medium">sans double authentification</span>
                            @endif
                        </p>
                    </div>
                    @unless ($isMe)
                        <div class="flex flex-wrap gap-1 flex-shrink-0">
                            @if ($administrator->hasTwoFactor())
                                <form method="POST" action="{{ route('admin.administrators.two-factor', $administrator) }}"
                                      @submit.prevent="$store.confirm.submit($el, {
                                          title: 'Retirer sa double authentification ?',
                                          message: @js($administrator->email.' se connectera avec son seul mot de passe. À faire seulement s\'il a perdu son téléphone.'),
                                          confirmLabel: 'Retirer',
                                          danger: true,
                                      })">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-2 rounded-xl text-gray-600 text-sm font-medium inline-flex items-center gap-1.5 hover:bg-gray-100">
                                        <x-lucide name="shield-off" class="w-4 h-4" /> Retirer le code
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.administrators.destroy', $administrator) }}"
                                  @submit.prevent="$store.confirm.submit($el, {
                                      title: 'Supprimer cet administrateur ?',
                                      message: @js($administrator->email.' ne pourra plus se connecter. Ses actions restent dans le journal.'),
                                      confirmLabel: 'Supprimer',
                                      danger: true,
                                  })">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-2 rounded-xl text-gray-500 text-sm font-medium inline-flex items-center gap-1.5 hover:bg-red-50 hover:text-red-600">
                                    <x-lucide name="trash-2" class="w-4 h-4" /> Supprimer
                                </button>
                            </form>
                        </div>
                    @endunless
                </article>
            @endforeach

            <p class="text-xs text-gray-500">
                Vous ne pouvez pas supprimer votre propre compte : il reste donc toujours au moins un administrateur.
                Gardez-en au moins deux, pour ne pas perdre l'accès si l'un oublie son mot de passe ou perd son téléphone.
            </p>
        </section>

        {{-- Création --}}
        <section class="xl:col-span-2 bg-white rounded-2xl shadow-lg p-6">
            <h2 class="text-lg font-bold text-gray-800 mb-1">Nouvel administrateur</h2>
            <p class="text-sm text-gray-500 mb-5">Il aura les mêmes pouvoirs que vous. Chaque action est inscrite au journal sous son email.</p>

            <form method="POST" action="{{ route('admin.administrators.store') }}" class="space-y-4"
                  @submit.prevent="$store.confirm.submit($el, { title: 'Créer cet administrateur ?', message: 'Il pourra tout consulter, modifier et supprimer.', confirmLabel: 'Créer le compte' })">
                @csrf
                <div>
                    <x-input-label for="email" value="Email de connexion *" />
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="190" class="{{ $inputClass }}">
                    <x-input-error :messages="$formErrors->get('email')" class="mt-2" />
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="password" value="Mot de passe *" />
                        <input id="password" type="password" name="password" required minlength="12" autocomplete="new-password" class="{{ $inputClass }}">
                        <x-input-error :messages="$formErrors->get('password')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="password_confirmation" value="Confirmation *" />
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="{{ $inputClass }}">
                    </div>
                </div>
                <p class="text-xs text-gray-500 -mt-2">12 caractères au moins.</p>
                <div class="pt-4 border-t border-gray-100">
                    <x-input-label for="current_password" value="Votre mot de passe actuel *" />
                    <input id="current_password" type="password" name="current_password" required autocomplete="current-password" class="{{ $inputClass }}">
                    <x-input-error :messages="$formErrors->get('current_password')" class="mt-2" />
                </div>
                <x-primary-button class="w-full">
                    <x-lucide name="plus" class="w-4 h-4" /> Créer le compte
                </x-primary-button>
            </form>
        </section>
    </div>
</x-space-layout>
