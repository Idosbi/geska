{{--
    Conversation d'un visiteur sans compte avec un déclarant (docs/regles-et-parcours.md,
    section 9), ouverte par le lien signé reçu par email (Public\ConversationController).
    Ni le nom ni les coordonnées du déclarant n'y figurent.
--}}
<x-public-layout title="Votre conversation" active="none">
    <section class="pt-32 pb-16">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <article class="bg-white rounded-2xl shadow-lg" data-conversation="{{ $root->id }}">
                <div class="flex items-start gap-4 p-6 border-b border-gray-100">
                    <span class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                        <x-lucide name="messages-square" class="w-6 h-6" />
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-lg font-bold text-gray-800">Votre conversation avec le déclarant</h1>
                        <p class="text-sm text-gray-500 mt-0.5">À propos de <span class="font-medium text-gray-700">« {{ $root->declaration->title }} »</span></p>
                    </div>
                </div>

                <x-conversation-thread :root="$root" side="initiator" counterpart="le déclarant" class="p-6" />

                <form method="POST" action="{{ $replyUrl }}" class="p-6 border-t border-gray-100 bg-gray-50 rounded-b-2xl">
                    @csrf
                    <label for="message" class="sr-only">Votre réponse</label>
                    <textarea id="message" name="message" rows="3" minlength="2" maxlength="2000" required
                              class="block w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm resize-none"
                              placeholder="Écrivez votre réponse...">{{ old('message') }}</textarea>
                    <x-input-error :messages="$errors->get('message')" class="mt-2" />
                    <div class="flex flex-wrap items-center justify-between gap-3 mt-3">
                        <p class="text-xs text-gray-500 flex items-center gap-1.5">
                            <x-lucide name="shield" class="w-3.5 h-3.5 flex-shrink-0" /> Votre email n'est pas communiqué au déclarant.
                        </p>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center gap-1.5">
                            <x-lucide name="send" class="w-4 h-4" /> Envoyer
                        </button>
                    </div>
                </form>
            </article>

            <p class="text-sm text-gray-500 text-center mt-6">
                Ses prochaines réponses vous arriveront par email, avec ce même lien. Pour tout retrouver au même endroit,
                <a href="{{ route('register') }}" class="font-medium text-brand-600 hover:underline">créez un compte</a>.
            </p>
        </div>
    </section>
</x-public-layout>
