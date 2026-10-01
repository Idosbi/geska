{{--
    Admin : mon compte (docs/regles-et-parcours.md, section 14) — email de connexion
    (mot de passe exigé), mot de passe et double authentification. Pas de téléphone ni de canal de notification :
    l'admin se connecte par email et ne reçoit pas de notifications d'objets.
--}}
<x-space-layout title="Mon compte" active="account">
    <div class="max-w-2xl space-y-6">
        <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8 flex items-center gap-4">
            <x-avatar :user="auth()->user()" class="w-14 h-14 text-lg" />
            <div class="min-w-0">
                <p class="text-lg font-bold text-gray-800">{{ auth()->user()->name }}</p>
                <p class="text-sm text-gray-500 truncate">{{ auth()->user()->email }} · compte créé le {{ auth()->user()->created_at->isoFormat('D MMMM YYYY') }}</p>
            </div>
        </section>

        <x-account.email-form :action="route('admin.account.email')" :email="auth()->user()->email" />
        <x-account.password-form />
        <x-account.two-factor-form />
    </div>
</x-space-layout>
