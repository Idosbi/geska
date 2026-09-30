{{-- Changer de mot de passe (Auth\PasswordController, route password.update), commun à tous les espaces --}}
<section class="bg-white rounded-2xl shadow-lg p-6 md:p-8">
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
            <input id="password_current" type="password" name="current_password" required class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500" autocomplete="current-password">
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password" value="Nouveau mot de passe" />
            <input id="password" type="password" name="password" required minlength="8" class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500" autocomplete="new-password">
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" value="Confirmer le nouveau mot de passe" />
            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500" autocomplete="new-password">
        </div>
        <x-primary-button><x-lucide name="key-round" class="w-4 h-4" /> Mettre à jour le mot de passe</x-primary-button>
    </form>
</section>
