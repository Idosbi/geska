{{--
    Double authentification de l'administrateur (Admin\TwoFactorController) : trois états —
    inactive, clé créée à confirmer par un premier code, active.
--}}
@use('App\Support\Totp')

@php
    $user = auth()->user();
    $bag = $errors->getBag('twoFactor');
    $pending = $user->two_factor_secret && ! $user->hasTwoFactor();
    $inputClass = 'block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500';
@endphp

<section class="bg-white rounded-2xl shadow-lg p-6 md:p-8" data-two-factor="{{ $user->hasTwoFactor() ? 'active' : ($pending ? 'pending' : 'off') }}">
    <h2 class="text-lg font-bold text-gray-800 mb-1 flex items-center gap-2">
        <x-lucide name="shield-check" class="w-5 h-5 text-brand-600" /> Double authentification
        @if ($user->hasTwoFactor())
            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">Active</span>
        @endif
    </h2>
    <p class="text-gray-500 text-sm mb-6">
        En plus du mot de passe, un code à 6 chiffres donné par une application (Google Authenticator, Microsoft Authenticator, Authy...).
        Même si votre mot de passe est volé, personne ne peut se connecter sans votre téléphone.
    </p>

    @if ($user->hasTwoFactor())
        <p class="text-sm text-gray-600 mb-4">Activée le {{ $user->two_factor_confirmed_at->isoFormat('D MMMM YYYY') }}.</p>
        <form method="POST" action="{{ route('admin.two-factor.disable') }}" class="space-y-4"
              x-data @submit.prevent="$store.confirm.submit($el, { title: 'Désactiver la double authentification ?', message: 'Votre compte ne sera plus protégé que par son mot de passe.', confirmLabel: 'Désactiver', danger: true })">
            @csrf
            @method('DELETE')
            <div>
                <x-input-label for="two_factor_password" value="Mot de passe actuel" />
                <input id="two_factor_password" type="password" name="current_password" required autocomplete="current-password" class="{{ $inputClass }}">
                <x-input-error :messages="$bag->get('current_password')" class="mt-2" />
            </div>
            <x-danger-button>Désactiver</x-danger-button>
        </form>
    @elseif ($pending)
        <ol class="list-decimal list-inside space-y-3 text-sm text-gray-700 mb-5">
            <li>Dans l'application, ajoutez un compte et choisissez « Saisir une clé de configuration ».</li>
            <li>
                Nom du compte : <span class="font-medium">GesKa</span>. Clé, de type « basée sur l'heure » :
                <span class="block mt-2 px-4 py-3 rounded-xl bg-gray-50 border border-gray-200 font-mono text-base tracking-wider text-gray-900 break-all select-all" data-secret>{{ Totp::display($user->two_factor_secret) }}</span>
            </li>
            <li>Saisissez ci-dessous le code à 6 chiffres que l'application affiche.</li>
        </ol>
        <form method="POST" action="{{ route('admin.two-factor.confirm') }}" class="space-y-4">
            @csrf
            <div>
                <x-input-label for="two_factor_code" value="Code à 6 chiffres" />
                <input id="two_factor_code" type="text" name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="000000"
                       class="{{ $inputClass }} font-mono tracking-widest max-w-[12rem]">
                <x-input-error :messages="$bag->get('code')" class="mt-2" />
            </div>
            <x-primary-button><x-lucide name="shield-check" class="w-4 h-4" /> Activer</x-primary-button>
        </form>
    @else
        <form method="POST" action="{{ route('admin.two-factor.enable') }}" class="space-y-4">
            @csrf
            <div>
                <x-input-label for="two_factor_password" value="Mot de passe actuel" />
                <input id="two_factor_password" type="password" name="current_password" required autocomplete="current-password" class="{{ $inputClass }}">
                <x-input-error :messages="$bag->get('current_password')" class="mt-2" />
            </div>
            <x-primary-button><x-lucide name="shield-check" class="w-4 h-4" /> Configurer</x-primary-button>
        </form>
    @endif
</section>
