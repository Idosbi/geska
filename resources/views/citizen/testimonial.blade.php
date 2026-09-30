{{-- Mon avis : publié immédiatement sur l'accueil, masquable par l'équipe (section 11) --}}
@use('App\Enums\TestimonialStatus')

<x-space-layout title="Mon avis" active="testimonial">
    <div class="max-w-2xl space-y-6">
        <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8">
            <h2 class="text-xl font-bold text-gray-800 mb-1">Laissez votre avis</h2>
            <p class="text-gray-500 mb-6">Votre témoignage aide d'autres citoyens à faire confiance à GesKa. Il est publié directement sur la page d'accueil.</p>

            <form method="POST" action="{{ route('citizen.testimonial.store') }}" class="space-y-6"
                  x-data="{ rating: {{ (int) old('rating', 0) }}, hover: 0 }">
                @csrf
                <div>
                    <x-input-label value="Votre note" />
                    <input type="hidden" name="rating" :value="rating">
                    <div class="flex items-center gap-1 mt-1" @mouseleave="hover = 0">
                        @foreach (range(1, 5) as $star)
                            <button type="button" @click="rating = {{ $star }}" @mouseenter="hover = {{ $star }}"
                                    class="p-1 transition-colors" :class="(hover || rating) >= {{ $star }} ? 'text-amber-400' : 'text-gray-300'"
                                    aria-label="{{ $star }} sur 5">
                                <x-lucide name="star" class="w-8 h-8" x-bind:fill="(hover || rating) >= {{ $star }} ? 'currentColor' : 'none'" />
                            </button>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('rating')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="message" value="Votre témoignage" />
                    <textarea id="message" name="message" rows="4" minlength="10" maxlength="1000" required
                              class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 resize-none"
                              placeholder="Partagez votre expérience avec GesKa...">{{ old('message') }}</textarea>
                    <x-input-error :messages="$errors->get('message')" class="mt-2" />
                </div>
                <x-primary-button class="w-full" ::disabled="rating < 1">
                    <x-lucide name="send" class="w-4 h-4" /> Envoyer mon témoignage
                </x-primary-button>
            </form>
        </section>

        @if ($testimonials->isNotEmpty())
            <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8">
                <h3 class="text-sm font-semibold text-gray-400 uppercase tracking-wide mb-4">Vos avis ({{ $testimonials->count() }})</h3>
                <div class="space-y-4">
                    @foreach ($testimonials as $testimonial)
                        <div class="border border-gray-100 rounded-xl p-4">
                            <div class="flex items-center justify-between gap-3 mb-2">
                                <div class="flex items-center gap-0.5 text-amber-400">
                                    @foreach (range(1, 5) as $star)
                                        <x-lucide name="star" :class="'w-4 h-4 '.($star <= $testimonial->rating ? '' : 'text-gray-200')" :fill="$star <= $testimonial->rating ? 'currentColor' : 'none'" />
                                    @endforeach
                                </div>
                                @if ($testimonial->status === TestimonialStatus::Published)
                                    <span class="inline-flex items-center gap-1 text-xs font-medium text-green-600"><x-lucide name="circle-check" class="w-3.5 h-3.5" /> Publié</span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-xs font-medium text-gray-500"><x-lucide name="eye-off" class="w-3.5 h-3.5" /> Masqué par l'équipe</span>
                                @endif
                            </div>
                            <p class="text-gray-600 italic">« {{ $testimonial->message }} »</p>
                            <p class="text-xs text-gray-400 mt-2">{{ $testimonial->created_at->isoFormat('D MMMM YYYY') }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-space-layout>
