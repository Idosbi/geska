{{--
    Demande de suppression du compte (section 11) : validée par l'équipe GesKa.
    Impossible pendant une restitution ou avec un objet trouvé pas encore restitué.
--}}
<x-space-layout title="Supprimer mon compte" active="settings">
    <div class="max-w-2xl space-y-6">
        <a href="{{ route('citizen.settings') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
            <x-lucide name="chevron-left" class="w-4 h-4" /> Paramètres
        </a>

        <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8 border border-red-100">
            <h2 class="text-lg font-bold text-red-700 mb-1 flex items-center gap-2">
                <x-lucide name="user-x" class="w-5 h-5" /> Supprimer mon compte
            </h2>

            @if ($user->deletion_requested_at)
                {{-- Demande déjà envoyée --}}
                <div class="mt-4 p-4 rounded-xl bg-amber-50 border border-amber-100 text-sm text-amber-800" data-deletion-pending>
                    Votre demande de suppression a été envoyée le {{ $user->deletion_requested_at->isoFormat('D MMMM YYYY') }}.
                    L'équipe GesKa va la traiter. Vous pouvez continuer à utiliser votre compte en attendant.
                </div>
                <form method="POST" action="{{ route('citizen.account-deletion.cancel') }}" class="mt-6"
                      x-data @submit.prevent="$store.confirm.submit($el, {
                          title: 'Annuler votre demande de suppression ?',
                          message: 'Votre compte sera conservé.',
                          confirmLabel: 'Annuler la demande',
                      })">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-5 py-3 rounded-xl border border-gray-300 text-gray-700 font-semibold hover:bg-gray-50">
                        Annuler ma demande
                    </button>
                </form>
            @else
                <p class="text-gray-600 text-sm mt-2">
                    Une fois votre demande validée par l'équipe GesKa, votre compte et <strong>toutes vos déclarations</strong>
                    (objets perdus, trouvés, C'est à moi, avis) seront définitivement supprimés.
                </p>

                @if ($blockers)
                    <div class="mt-6 p-4 rounded-xl bg-gray-50 border border-gray-200" data-deletion-blocked>
                        <p class="font-semibold text-gray-800 mb-2">Vous ne pouvez pas encore demander la suppression :</p>
                        <ul class="list-disc list-inside space-y-1 text-sm text-gray-600">
                            @foreach ($blockers as $blocker)
                                <li>{{ $blocker }}</li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <form method="POST" action="{{ route('citizen.account-deletion.request') }}" class="mt-6 space-y-4"
                          x-data @submit.prevent="$store.confirm.submit($el, {
                              title: 'Demander la suppression de votre compte ?',
                              message: 'Après validation par l\'équipe GesKa, votre compte et toutes vos déclarations seront supprimés définitivement.',
                              confirmLabel: 'Demander la suppression',
                              danger: true,
                          })">
                        @csrf
                        <div>
                            <x-input-label for="password" value="Confirmez avec votre mot de passe" />
                            <x-text-input id="password" type="password" name="password" class="block mt-1 w-full" required autocomplete="current-password" />
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>
                        <button type="submit" class="px-5 py-3 rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold inline-flex items-center gap-2">
                            <x-lucide name="user-x" class="w-4 h-4" /> Demander la suppression
                        </button>
                    </form>
                @endif
            @endif
        </section>
    </div>
</x-space-layout>
