{{--
    Fiche d'un objet après vérification de son numéro exact (docs/regles-et-parcours.md,
    sections 8 et 9) : nom du déclarant, jamais son téléphone ni son email.
    « Contacter » : message relayé par GesKa, comme dans Parcourir.
--}}
@use('App\Enums\DeclarationType')

@php
    $d = $declaration;
    $photo = $d->photoUrl();
    $contactErrors = $errors->getBag('contact');
@endphp

<x-public-layout :title="$d->title" active="verify">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('verify') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-6">
            <x-lucide name="chevron-left" class="w-4 h-4" /> Retour à la vérification
        </a>

        <article class="bg-white rounded-2xl shadow-lg overflow-hidden" data-consult="{{ $d->id }}">
            @if ($photo)
                <button type="button" @click="$store.viewer.show(@js($photo))" class="block w-full bg-gray-50 border-b border-gray-100 cursor-zoom-in" title="Agrandir la photo">
                    <img src="{{ $photo }}" alt="{{ $d->title }}" class="w-full h-64 object-contain">
                </button>
            @endif
            <div class="p-6 md:p-8">
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div class="min-w-0">
                        <h1 class="text-2xl font-bold text-gray-800">{{ $d->title }}</h1>
                        <p class="text-sm text-gray-400 mt-1 flex items-center gap-1">
                            <x-lucide :name="$d->category->icon()" class="w-4 h-4" /> {{ $d->type === DeclarationType::Mine ? 'Enregistré par son propriétaire' : $d->type->label() }} · {{ $d->categoryLabel() }}
                        </p>
                    </div>
                    <div class="flex flex-col items-end gap-2 flex-shrink-0">
                        @unless ($d->type === DeclarationType::Mine)
                            <span class="px-3 py-1 rounded-full text-xs font-medium {{ $d->status->badgeClasses() }}">{{ $d->statusLabel() }}</span>
                        @endunless
                        @if ($d->is_official)
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-700 inline-flex items-center gap-1">
                                <x-lucide name="shield-check" class="w-3.5 h-3.5" /> Officiel
                            </span>
                        @endif
                    </div>
                </div>

                <dl class="divide-y divide-gray-100 text-sm">
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-gray-500">Déclaré par</dt>
                        <dd class="font-medium text-gray-800 text-right" data-declarant-name>{{ $d->user->name }}</dd>
                    </div>
                    @if ($d->city || $d->location)
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-gray-500">Lieu</dt>
                            <dd class="font-medium text-gray-800 text-right">{{ collect([$d->city, $d->location])->filter()->join(' — ') }}</dd>
                        </div>
                    @endif
                    @if ($d->event_date)
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-gray-500">{{ $d->type === DeclarationType::Found ? 'Trouvé le' : 'Perdu le' }}</dt>
                            <dd class="font-medium text-gray-800 text-right">{{ $d->event_date->isoFormat('D MMMM YYYY') }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-gray-500">Déclaré le</dt>
                        <dd class="font-medium text-gray-800 text-right">{{ $d->created_at->isoFormat('D MMMM YYYY') }}</dd>
                    </div>
                </dl>
                @if ($d->description && $d->type !== DeclarationType::Mine)
                    <p class="text-sm text-gray-600 mt-4 whitespace-pre-line">{{ $d->description }}</p>
                @endif

                @if ($d->type !== DeclarationType::Found)
                    <p class="mt-5 text-sm text-red-700 bg-red-50 border border-red-100 rounded-xl p-3 flex items-start gap-2">
                        <x-lucide name="triangle-alert" class="w-4 h-4 mt-0.5 flex-shrink-0" />
                        <span>Cet objet appartient à quelqu'un d'autre. Ne l'achetez pas : si on vous le propose, prévenez le propriétaire ci-dessous.</span>
                    </p>
                @endif
            </div>
        </article>

        {{-- Contacter le déclarant : message relayé, il répondra par email --}}
        <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8 mt-6">
            <h2 class="text-lg font-bold text-gray-800 mb-1">Contacter le déclarant</h2>
            <p class="text-sm text-gray-500 mb-5">
                Votre message est transmis par GesKa ; la réponse arrivera à <strong>{{ auth()->user()->email }}</strong>.
                Vous ne verrez pas ses coordonnées.
            </p>
            <form method="POST" action="{{ route('browse.contact', $d) }}" class="space-y-4">
                @csrf
                <textarea name="message" rows="4" minlength="10" maxlength="2000" required aria-label="Votre message"
                          class="block w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 resize-none text-sm"
                          placeholder="Ex : on me propose cet appareil à la vente au marché de Rood Woko...">{{ old('message') }}</textarea>
                <x-input-error :messages="$contactErrors->get('message')" />
                <x-primary-button><x-lucide name="send" class="w-4 h-4" /> Envoyer</x-primary-button>
            </form>
        </section>
    </div>
</x-public-layout>
