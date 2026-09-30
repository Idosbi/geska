{{-- Aide et support (rubrique de Paramètres) : questions fréquentes + message à l'équipe --}}
@php
    $faq = [
        ['q' => "Où trouver l'IMEI de mon téléphone ?",
         'a' => "Composez *#06# sur le téléphone. S'il est perdu, l'IMEI est inscrit sur le carton d'emballage ou sur la facture d'achat."],
        ['q' => "Où trouver l'adresse MAC de mon ordinateur ?",
         'a' => "Dans les paramètres Wi-Fi de l'ordinateur (section « À propos » ou « État »). Elle figure souvent aussi sur l'étiquette sous l'ordinateur."],
        ['q' => 'Pourquoi enregistrer mes objets dans « C\'est à moi » ?',
         'a' => "Un objet enregistré est reconnu si quelqu'un vérifie son numéro avant de l'acheter. Et en cas de perte, vous le déclarez perdu en un clic, formulaire déjà rempli."],
        ['q' => 'Comment se passe une restitution ?',
         'a' => "Quand un objet trouvé correspond à votre perte, vous confirmez que c'est le vôtre : vous voyez alors les coordonnées de l'autre personne pour convenir d'une remise. La restitution n'est terminée que lorsque vous l'avez confirmée tous les deux."],
        ['q' => 'Mes coordonnées sont-elles visibles par tout le monde ?',
         'a' => "Non. Dans « Parcourir », personne ne voit votre nom, votre téléphone ou votre email. On vous contacte par le bouton « Contacter », relayé par GesKa. Vos coordonnées ne sont partagées qu'avec l'autre partie d'une restitution."],
        ['q' => "Le numéro de ma pièce d'identité est-il public ?",
         'a' => "Jamais. Il sert uniquement à rapprocher une pièce perdue d'une pièce trouvée, et à la vérification par le numéro exact."],
    ];
@endphp

<x-space-layout title="Aide et support" active="settings">
    <div class="max-w-2xl space-y-6">
        <a href="{{ route('citizen.settings') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
            <x-lucide name="chevron-left" class="w-4 h-4" /> Paramètres
        </a>

        <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8">
            <h2 class="text-lg font-bold text-gray-800 mb-4">Questions fréquentes</h2>
            <div class="divide-y divide-gray-100">
                @foreach ($faq as $item)
                    <details class="group py-3">
                        <summary class="flex items-center justify-between gap-4 cursor-pointer list-none font-medium text-gray-800">
                            {{ $item['q'] }}
                            <x-lucide name="chevron-down" class="w-5 h-5 text-gray-400 transition-transform group-open:rotate-180 flex-shrink-0" />
                        </summary>
                        <p class="text-sm text-gray-600 mt-2 leading-relaxed">{{ $item['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8">
            <h2 class="text-lg font-bold text-gray-800 mb-1">Contacter l'équipe GesKa</h2>
            <p class="text-gray-500 text-sm mb-6">Nous vous répondrons à <strong>{{ auth()->user()->email }}</strong>.</p>
            <form method="POST" action="{{ route('citizen.help.contact') }}" class="space-y-4">
                @csrf
                <div>
                    <x-input-label for="message" value="Votre message" />
                    <textarea id="message" name="message" rows="5" minlength="10" maxlength="2000" required
                              class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 resize-none">{{ old('message') }}</textarea>
                    <x-input-error :messages="$errors->get('message')" class="mt-2" />
                </div>
                <x-primary-button><x-lucide name="send" class="w-4 h-4" /> Envoyer</x-primary-button>
            </form>
        </section>
    </div>
</x-space-layout>
