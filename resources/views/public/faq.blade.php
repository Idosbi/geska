{{-- FAQ publique (docs/regles-et-parcours.md, section 13) — même liste que « Aide et support » (App\Support\Faq) --}}
<x-public-layout title="Questions fréquentes" active="faq" over-hero>
    <x-public-hero badge="Questions fréquentes" title="Comment pouvons-nous vous aider ?">
        Les réponses aux questions les plus courantes sur GesKa. Vous ne trouvez pas ce que vous cherchez ?
        <a href="{{ route('contact') }}" class="text-brand-300 hover:text-brand-200 underline">Contactez-nous</a>.
    </x-public-hero>

    <section class="py-16">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3">
            @foreach ($faq as $item)
                <details class="group bg-white rounded-2xl shadow-lg overflow-hidden" data-faq>
                    <summary class="flex items-center justify-between gap-4 p-5 md:p-6 cursor-pointer list-none font-semibold text-gray-800">
                        <span>{{ $item['q'] }}</span>
                        <x-lucide name="chevron-down" class="w-5 h-5 text-gray-400 flex-shrink-0 transition-transform group-open:rotate-180" />
                    </summary>
                    <p class="px-5 md:px-6 pb-5 md:pb-6 text-gray-600 leading-relaxed">{{ $item['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>

    <section class="py-14 bg-gray-900">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-4">Une autre question ?</h2>
            <p class="text-gray-300 text-lg mb-8">Notre équipe vous répond dès que possible.</p>
            <a href="{{ route('contact') }}" class="inline-block px-10 py-4 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold text-lg hover:shadow-lg hover:shadow-brand-500/30 transition">
                Nous contacter
            </a>
        </div>
    </section>
</x-public-layout>
