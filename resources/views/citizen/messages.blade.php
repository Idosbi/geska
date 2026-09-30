{{--
    Messages reçus au sujet de mes déclarations, via "Contacter" (site public).
    L'expéditeur n'a jamais vu mon email ; je peux lui répondre par email.
--}}
<x-space-layout title="Messages" active="messages">
    <p class="text-gray-500 mb-6">Messages reçus au sujet de vos objets déclarés.</p>

    <div class="space-y-3 max-w-3xl">
        @forelse ($messages as $message)
            <article @class([
                'rounded-xl p-4 border',
                'bg-white border-gray-100' => $message->read_at,
                'bg-brand-50/40 border-brand-200' => ! $message->read_at,
            ]) data-message="{{ $message->id }}" @if (! $message->read_at) data-unread @endif>
                <div class="flex items-start justify-between gap-3 mb-2">
                    <div class="min-w-0">
                        <p class="font-semibold text-gray-800 truncate">{{ $message->sender_name }}</p>
                        <p class="text-xs text-gray-500">
                            À propos de « {{ $message->declaration->title }} »
                        </p>
                    </div>
                    <span class="text-xs text-gray-400 flex-shrink-0">{{ $message->created_at->isoFormat('D MMM YYYY, HH:mm') }}</span>
                </div>
                <p class="text-sm text-gray-600 whitespace-pre-line">{{ $message->message }}</p>
                <div class="flex items-center justify-between mt-3 pt-3 border-t border-gray-100">
                    <a href="mailto:{{ $message->sender_email }}?subject={{ rawurlencode('GesKa — '.$message->declaration->title) }}"
                       class="text-xs font-medium text-brand-600 hover:underline inline-flex items-center gap-1">
                        <x-lucide name="reply" class="w-3.5 h-3.5" /> Répondre par email ({{ $message->sender_email }})
                    </a>
                    @unless ($message->read_at)
                        <form method="POST" action="{{ route('citizen.messages.read', $message) }}">
                            @csrf
                            <button type="submit" class="text-xs text-gray-400 hover:text-gray-600">Marquer comme lu</button>
                        </form>
                    @endunless
                </div>
            </article>
        @empty
            <div class="text-center py-16 text-gray-400">
                <x-lucide name="inbox" class="w-16 h-16 mx-auto mb-4 opacity-50" />
                <p>Aucun message reçu pour le moment</p>
            </div>
        @endforelse
    </div>
</x-space-layout>
