{{-- Contact : message à l'équipe GesKa (docs/regles-et-parcours.md, section 13) --}}
@php
    $user = auth()->user();
    $inputClass = 'block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500';
@endphp

<x-public-layout title="Contact" active="contact">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="text-center mb-10">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800 mb-3">Contactez-nous</h1>
            <p class="text-gray-600 text-lg">Une question, une suggestion, un problème ? Écrivez à l'équipe GesKa.</p>
        </div>

        <div class="grid md:grid-cols-5 gap-8">
            <div class="md:col-span-2 space-y-4">
                <div class="bg-white rounded-2xl shadow-lg p-6 flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 flex items-center justify-center flex-shrink-0">
                        <x-lucide name="mail" class="w-6 h-6 text-white" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-semibold text-gray-800 mb-1">Email</h2>
                        <a href="mailto:{{ config('geska.contact.email') }}" class="text-gray-600 hover:text-brand-600 break-all">{{ config('geska.contact.email') }}</a>
                    </div>
                </div>
                <div class="bg-white rounded-2xl shadow-lg p-6 flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 flex items-center justify-center flex-shrink-0">
                        <x-lucide name="map-pin" class="w-6 h-6 text-white" />
                    </div>
                    <div>
                        <h2 class="font-semibold text-gray-800 mb-1">Adresse</h2>
                        <p class="text-gray-600">Ouagadougou, Burkina Faso</p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl shadow-lg p-6 flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 flex items-center justify-center flex-shrink-0">
                        <x-lucide name="circle-help" class="w-6 h-6 text-white" />
                    </div>
                    <div>
                        <h2 class="font-semibold text-gray-800 mb-1">Questions fréquentes</h2>
                        <a href="{{ route('faq') }}" class="text-brand-600 hover:underline">Consulter la FAQ</a>
                    </div>
                </div>
                <p class="text-sm text-gray-500 flex items-start gap-2 px-1">
                    <x-lucide name="info" class="w-4 h-4 mt-0.5 flex-shrink-0 text-gray-400" />
                    <span>Pour joindre la personne qui a déclaré un objet, utilisez le bouton « Contacter » dans
                        <a href="{{ route('browse') }}" class="text-brand-600 hover:underline">Parcourir</a>.</span>
                </p>
            </div>

            <form method="POST" action="{{ route('contact.send') }}" class="md:col-span-3 bg-white rounded-2xl shadow-lg p-6 md:p-8 space-y-4"
                  @submit.prevent="$store.confirm.submit($el, { title: 'Envoyer ce message ?', message: 'Il sera transmis à l\'équipe GesKa, qui vous répondra par email.', confirmLabel: 'Envoyer' })">
                @csrf
                @guest
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="sender_name" value="Nom complet *" />
                            <input id="sender_name" type="text" name="sender_name" value="{{ old('sender_name') }}" required maxlength="150" class="{{ $inputClass }}" placeholder="Votre nom">
                            <x-input-error :messages="$errors->get('sender_name')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="sender_email" value="Email *" />
                            <input id="sender_email" type="email" name="sender_email" value="{{ old('sender_email') }}" required maxlength="190" class="{{ $inputClass }}" placeholder="votre@email.com">
                            <x-input-error :messages="$errors->get('sender_email')" class="mt-2" />
                        </div>
                    </div>
                @else
                    <p class="text-sm text-gray-500">Nous vous répondrons à <strong>{{ $user->email }}</strong>.</p>
                @endguest
                <div>
                    <x-input-label for="subject" value="Sujet *" />
                    <input id="subject" type="text" name="subject" value="{{ old('subject') }}" required maxlength="150" class="{{ $inputClass }}" placeholder="Sujet de votre message">
                    <x-input-error :messages="$errors->get('subject')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="message" value="Message *" />
                    <textarea id="message" name="message" rows="6" minlength="10" maxlength="2000" required
                              class="{{ $inputClass }} resize-none" placeholder="Votre message...">{{ old('message') }}</textarea>
                    <x-input-error :messages="$errors->get('message')" class="mt-2" />
                </div>
                <x-primary-button class="w-full">
                    <x-lucide name="send" class="w-4 h-4" /> Envoyer le message
                </x-primary-button>
            </form>
        </div>
    </div>
</x-public-layout>
