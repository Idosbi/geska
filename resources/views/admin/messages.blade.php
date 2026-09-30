{{-- Messages à l'équipe GesKa (page Contact, Aide et support) : on y répond par email --}}
<x-space-layout title="Messages à l'équipe" active="messages">
    <p class="text-gray-500 mb-6">Messages reçus depuis la page Contact et « Aide et support ». Répondez par email.</p>

    <div class="space-y-4">
        @forelse ($messages as $message)
            @php $unread = ! $message->read_at; @endphp
            <article @class(['bg-white rounded-2xl shadow-lg p-6', 'ring-2 ring-brand-200' => $unread]) data-message="{{ $message->id }}">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 mb-3">
                    <div class="min-w-0">
                        <p class="font-semibold text-gray-800">
                            {{ $message->subject ?: 'Aide et support' }}
                            @if ($unread)
                                <span class="ml-2 px-2 py-0.5 rounded-full text-xs font-medium bg-brand-100 text-brand-700">Nouveau</span>
                            @endif
                        </p>
                        <p class="text-sm text-gray-500 break-all">
                            {{ $message->sender_name }} · {{ $message->sender_email }}
                            @if ($message->sender)
                                <span class="text-xs text-gray-400">(compte GesKa)</span>
                            @endif
                        </p>
                    </div>
                    <p class="text-xs text-gray-400 flex-shrink-0">{{ $message->created_at->isoFormat('D MMMM YYYY [à] HH[h]mm') }}</p>
                </div>
                <p class="text-gray-700 whitespace-pre-line">{{ $message->message }}</p>
                <div class="flex flex-wrap gap-2 mt-4">
                    <a href="mailto:{{ $message->sender_email }}?subject={{ rawurlencode('Re: '.($message->subject ?: 'Votre message à GesKa')) }}"
                       class="px-4 py-2 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center gap-1.5">
                        <x-lucide name="reply" class="w-4 h-4" /> Répondre par email
                    </a>
                    @if ($unread)
                        <form method="POST" action="{{ route('admin.messages.read', $message) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl border border-gray-200 text-gray-600 text-sm font-medium hover:bg-gray-50">Marquer comme lu</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="text-center py-16 text-gray-400">
                <x-lucide name="inbox" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                <p>Aucun message</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $messages->links() }}</div>
</x-space-layout>
