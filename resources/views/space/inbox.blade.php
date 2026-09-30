{{--
    Boîte de réception : notifications du site et messages reçus via « Contacter »
    (App\Support\Inbox). Cliquer une notification ouvre l'objet concerné ; un message
    se lit ici, on y répond par email (l'expéditeur n'a jamais vu mon adresse).
--}}
@use('App\Models\ContactMessage')
@use('App\Support\Inbox')

@php $totalUnread = array_sum($unread); @endphp

<x-space-layout title="Boîte de réception" active="inbox">
    <div class="max-w-3xl">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            {{-- Onglets --}}
            <nav class="flex flex-wrap gap-2" aria-label="Onglets de la boîte de réception">
                @foreach (Inbox::TABS as $key => $label)
                    @php
                        $isActive = $tab === $key;
                        $count = $key === 'tout' ? $totalUnread : $unread[$key];
                    @endphp
                    <a href="{{ space_route('inbox', $key === 'tout' ? [] : ['onglet' => $key]) }}" data-tab="{{ $key }}"
                       @if ($isActive) aria-current="page" @endif
                       @class(['px-4 py-2 rounded-xl text-sm font-medium inline-flex items-center gap-2',
                               'bg-brand-500 text-white' => $isActive,
                               'bg-white text-gray-600 hover:bg-gray-100 shadow-sm' => ! $isActive])>
                        {{ $label }}
                        @if ($count)
                            <span @class(['min-w-[20px] h-5 px-1.5 rounded-full text-xs font-semibold inline-flex items-center justify-center',
                                          'bg-white/25 text-white' => $isActive, 'bg-brand-100 text-brand-700' => ! $isActive])>{{ $count }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            @if ($totalUnread)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-sm text-brand-600 hover:underline">Tout marquer comme lu</button>
                </form>
            @endif
        </div>

        <div class="space-y-3">
            @forelse ($items as $item)
                @if ($item instanceof ContactMessage)
                    {{-- Message reçu via « Contacter » --}}
                    <article @class(['rounded-2xl p-5 border shadow-sm',
                                     'bg-white border-gray-100' => $item->read_at,
                                     'bg-brand-50/40 border-brand-200' => ! $item->read_at])
                             data-message="{{ $item->id }}" @if (! $item->read_at) data-unread @endif>
                        <div class="flex items-start gap-3">
                            <span class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                                <x-lucide name="mail" class="w-5 h-5" />
                            </span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-gray-800 truncate">Message de {{ $item->sender_name }}</p>
                                        <p class="text-xs text-gray-500">À propos de « {{ $item->declaration->title }} »</p>
                                    </div>
                                    <span class="text-xs text-gray-400 flex-shrink-0">{{ $item->created_at->isoFormat('D MMM YYYY, HH:mm') }}</span>
                                </div>
                                <p class="text-sm text-gray-600 whitespace-pre-line mt-2">{{ $item->message }}</p>
                                <div class="flex flex-wrap items-center justify-between gap-2 mt-3 pt-3 border-t border-gray-100">
                                    <a href="mailto:{{ $item->sender_email }}?subject={{ rawurlencode('GesKa — '.$item->declaration->title) }}"
                                       class="text-xs font-medium text-brand-600 hover:underline inline-flex items-center gap-1">
                                        <x-lucide name="reply" class="w-3.5 h-3.5" /> Répondre par email ({{ $item->sender_email }})
                                    </a>
                                    @unless ($item->read_at)
                                        <form method="POST" action="{{ space_route('messages.read', $item) }}">
                                            @csrf
                                            <button type="submit" class="text-xs text-gray-400 hover:text-gray-600">Marquer comme lu</button>
                                        </form>
                                    @endunless
                                </div>
                            </div>
                        </div>
                    </article>
                @else
                    {{-- Notification : un clic la marque lue et mène à l'objet --}}
                    <form method="POST" action="{{ route('notifications.open', $item->id) }}" data-notification="{{ $item->id }}" @if (! $item->read_at) data-unread @endif>
                        @csrf
                        <button type="submit" @class(['w-full text-left rounded-2xl p-5 border shadow-sm flex items-start gap-3 transition-colors',
                                                     'bg-white border-gray-100 hover:bg-gray-50' => $item->read_at,
                                                     'bg-brand-50/40 border-brand-200 hover:bg-brand-50' => ! $item->read_at])>
                            <span class="w-10 h-10 rounded-xl bg-brand-100 text-brand-600 flex items-center justify-center flex-shrink-0">
                                <x-lucide :name="Inbox::icon($item)" class="w-5 h-5" />
                            </span>
                            <span class="flex-1 min-w-0">
                                <span class="flex items-start justify-between gap-3">
                                    <span @class(['block', 'font-semibold text-gray-800' => ! $item->read_at, 'font-medium text-gray-700' => $item->read_at])>{{ $item->data['title'] ?? '' }}</span>
                                    <span class="text-xs text-gray-400 flex-shrink-0">{{ $item->created_at->isoFormat('D MMM YYYY, HH:mm') }}</span>
                                </span>
                                @if (! empty($item->data['message']))
                                    <span class="block text-sm text-gray-600 mt-1">{{ $item->data['message'] }}</span>
                                @endif
                                @if (! empty($item->data['link']))
                                    <span class="inline-flex items-center gap-1 text-xs font-medium text-brand-600 mt-2">Voir l'objet <x-lucide name="arrow-right" class="w-3.5 h-3.5" /></span>
                                @endif
                            </span>
                        </button>
                    </form>
                @endif
            @empty
                <div class="text-center py-16 text-gray-400">
                    <x-lucide name="inbox" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                    <p>{{ match ($tab) { 'notifications' => 'Aucune notification', 'messages' => 'Aucun message reçu pour le moment', default => 'Votre boîte de réception est vide' } }}</p>
                </div>
            @endforelse
        </div>

        <x-pagination :paginator="$items" />
    </div>
</x-space-layout>
