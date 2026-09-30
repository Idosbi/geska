{{--
    Changer l'adresse email de connexion (mot de passe actuel exigé), commun à tous
    les espaces : <x-account.email-form :action="space_route('account.email')" :email="$user->email" />
--}}
@props(['action', 'email'])

<section class="bg-white rounded-2xl shadow-lg p-6 md:p-8">
    <h2 class="text-lg font-bold text-gray-800 mb-1 flex items-center gap-2"><x-lucide name="mail" class="w-5 h-5 text-brand-600" /> Adresse email</h2>
    <p class="text-gray-500 text-sm mb-6">Elle vous sert à vous connecter. Votre mot de passe est demandé pour la changer.</p>
    <form method="POST" action="{{ $action }}" class="space-y-4"
          x-data @submit.prevent="$store.confirm.submit($el, {
              title: 'Changer votre adresse email ?',
              message: 'Vous vous connecterez désormais avec ' + $el.email.value + '.',
              confirmLabel: 'Changer l\'email',
          })">
        @csrf
        @method('PATCH')
        <div>
            <x-input-label for="email" value="Nouvelle adresse email" />
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500" autocomplete="email">
            <x-input-error :messages="$errors->updateEmail->get('email')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="email_current_password" value="Mot de passe actuel" />
            <input id="email_current_password" type="password" name="current_password" required class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500" autocomplete="current-password">
            <x-input-error :messages="$errors->updateEmail->get('current_password')" class="mt-2" />
        </div>
        <x-primary-button><x-lucide name="save" class="w-4 h-4" /> Changer l'email</x-primary-button>
    </form>
</section>
