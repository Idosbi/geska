{{-- Modération des avis (docs/regles-et-parcours.md, section 14) : masquer / republier --}}
@use('App\Enums\TestimonialStatus')

@php
    $tabs = [
        ['label' => 'Tous', 'status' => null],
        ['label' => 'Publiés', 'status' => TestimonialStatus::Published],
        ['label' => 'Masqués', 'status' => TestimonialStatus::Hidden],
    ];
@endphp

<x-space-layout title="Avis" active="testimonials">
    <div class="flex flex-wrap gap-2 mb-6">
        @foreach ($tabs as $tab)
            @php $isActive = $status === $tab['status']; @endphp
            <a href="{{ route('admin.testimonials', $tab['status'] ? ['statut' => $tab['status']->value] : []) }}"
               @class(['px-4 py-2 rounded-xl text-sm font-medium',
                       'bg-brand-500 text-white' => $isActive,
                       'bg-white text-gray-600 hover:bg-gray-100 shadow-sm' => ! $isActive])>
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>

    <div class="space-y-4">
        @forelse ($testimonials as $testimonial)
            @php $hidden = $testimonial->status === TestimonialStatus::Hidden; @endphp
            <article @class(['bg-white rounded-2xl shadow-lg p-6 flex flex-col md:flex-row md:items-start gap-4', 'opacity-60' => $hidden]) data-testimonial="{{ $testimonial->id }}">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1 mb-2" aria-label="{{ $testimonial->rating }} sur 5">
                        @for ($star = 1; $star <= 5; $star++)
                            <x-lucide name="star" :class="$star <= $testimonial->rating ? 'w-4 h-4 text-amber-400 fill-amber-400' : 'w-4 h-4 text-gray-200'" />
                        @endfor
                        @if ($hidden)
                            <span class="ml-2 px-2 py-0.5 rounded-full text-xs font-medium bg-gray-200 text-gray-600">Masqué</span>
                        @endif
                    </div>
                    <p class="text-gray-700">« {{ $testimonial->message }} »</p>
                    <p class="text-xs text-gray-400 mt-2">{{ $testimonial->user->name }} · {{ $testimonial->user->city }} · {{ $testimonial->created_at->isoFormat('D MMMM YYYY') }}</p>
                </div>
                <form method="POST" action="{{ route('admin.testimonials.update', $testimonial) }}" class="flex-shrink-0"
                      @submit.prevent="$store.confirm.submit($el, {
                          title: @js($hidden ? 'Republier cet avis ?' : 'Masquer cet avis ?'),
                          message: @js($hidden ? 'Il pourra de nouveau apparaître sur la page d\'accueil.' : 'Il n\'apparaîtra plus sur le site. Vous pourrez le republier.'),
                          confirmLabel: @js($hidden ? 'Republier' : 'Masquer'),
                          danger: @js(! $hidden),
                      })">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $hidden ? TestimonialStatus::Published->value : TestimonialStatus::Hidden->value }}">
                    <button type="submit" @class(['px-4 py-2 rounded-xl text-sm font-medium inline-flex items-center gap-1.5',
                                                  'border border-gray-200 text-gray-600 hover:bg-gray-50' => ! $hidden,
                                                  'bg-brand-500 text-white hover:bg-brand-600' => $hidden])>
                        <x-lucide :name="$hidden ? 'eye' : 'eye-off'" class="w-4 h-4" /> {{ $hidden ? 'Republier' : 'Masquer' }}
                    </button>
                </form>
            </article>
        @empty
            <div class="text-center py-16 text-gray-400">
                <x-lucide name="star" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                <p>Aucun avis</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $testimonials->links() }}</div>
</x-space-layout>
