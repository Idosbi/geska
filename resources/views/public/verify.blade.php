{{-- Vérifier un numéro, ouvert à tous (docs/regles-et-parcours.md, section 8) --}}
<x-public-layout title="Vérifier un numéro" active="verify">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="text-center mb-8">
            <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-600 text-white flex items-center justify-center mx-auto mb-4">
                <x-lucide name="search-check" class="w-7 h-7" />
            </div>
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800 mb-3">Vérifier un numéro</h1>
            <p class="text-gray-600">
                Avant d'acheter un téléphone ou un ordinateur d'occasion, vérifiez qu'il n'a pas été déclaré perdu ou volé.
                Saisissez le numéro <strong>exact</strong> : aucun fragment n'est accepté.
            </p>
        </div>

        <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8">
            <x-verify-form :action="route('verify')" :error="$errors->first('identifier') ?: null" />

            @if ($result)
                <x-verification-result :result="$result" class="mt-6">
                    {{-- Autorité : la déclaration trouvée et son déclarant (section 9) --}}
                    @if ($result->declaration && auth()->user()?->isAuthority())
                        <x-verification-details :declaration="$result->declaration" />
                        @if ($result->hasRegisteredOwner())
                            <x-verification-details :declaration="$result->ownerRecord" />
                        @endif
                    @endif
                </x-verification-result>
            @endif
        </section>

        {{-- Ce que signifie chaque résultat --}}
        <section class="mt-8 grid sm:grid-cols-2 gap-4 text-sm">
            <div class="bg-white rounded-2xl shadow p-5">
                <p class="font-semibold text-red-700 flex items-center gap-2 mb-1"><x-lucide name="triangle-alert" class="w-4 h-4" /> Non recommandé</p>
                <p class="text-gray-600">Déclaré perdu ou volé, ou déjà enregistré par son propriétaire. Ne l'achetez pas.</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5">
                <p class="font-semibold text-amber-700 flex items-center gap-2 mb-1"><x-lucide name="triangle-alert" class="w-4 h-4" /> Trouvé, mais enregistré</p>
                <p class="text-gray-600">Déclaré trouvé alors qu'un propriétaire l'a enregistré. Ne l'achetez pas : prévenez son propriétaire.</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5">
                <p class="font-semibold text-gray-700 flex items-center gap-2 mb-1"><x-lucide name="search" class="w-4 h-4" /> Inconnu</p>
                <p class="text-gray-600">Aucune déclaration pour ce numéro. Restez prudent : demandez la facture.</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5">
                <p class="font-semibold text-amber-700 flex items-center gap-2 mb-1"><x-lucide name="id-card" class="w-4 h-4" /> Pièce d'identité</p>
                <p class="text-gray-600">On indique seulement si la pièce a été déclarée perdue ou trouvée.</p>
            </div>
        </section>

        @guest
            <p class="mt-8 text-center text-sm text-gray-500">
                Vous possédez un appareil ? <a href="{{ route('register') }}" class="text-brand-600 font-medium hover:underline">Créez un compte</a>
                et enregistrez-le dans « C'est à moi » : il sera reconnu si quelqu'un vérifie son numéro.
            </p>
        @endguest
    </div>
</x-public-layout>
