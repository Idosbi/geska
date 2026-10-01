{{-- Aide et support (entrée de la sidebar) : questions fréquentes (App\Support\Faq, comme la FAQ publique) + message à l'équipe --}}
@php $faq = \App\Support\Faq::items(); @endphp

<x-space-layout title="Aide et support" active="help">
    <div class="max-w-2xl space-y-6">
        {{-- Présentation de bienvenue (citoyen) : à revoir quand on veut --}}
        @if (auth()->user()->isCitizen())
            <a href="{{ route('citizen.home', ['presentation' => 1]) }}" data-replay-onboarding
               class="bg-white rounded-2xl shadow-lg p-5 flex items-center gap-4 hover:shadow-xl transition-shadow">
                <span class="w-12 h-12 rounded-xl bg-brand-100 text-brand-600 flex items-center justify-center flex-shrink-0">
                    <x-lucide name="sparkles" class="w-6 h-6" />
                </span>
                <span class="flex-1 min-w-0">
                    <span class="block font-semibold text-gray-800">Revoir la présentation</span>
                    <span class="block text-sm text-gray-500">Déclarer une perte, enregistrer un objet, restituer : GesKa en trois étapes.</span>
                </span>
                <x-lucide name="arrow-right" class="w-5 h-5 text-gray-400 flex-shrink-0" />
            </a>
        @endif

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
            <form method="POST" action="{{ space_route('help.contact') }}" class="space-y-4">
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
