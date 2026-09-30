{{-- Une notification (cloche ou Vue d'ensemble) : l'ouvrir la marque comme lue puis mène à son lien --}}
@props(['notification', 'compact' => false])
<form method="POST" action="{{ route('notifications.open', $notification->id) }}">
    @csrf
    <button type="submit" class="w-full text-left px-4 py-3 hover:bg-gray-50 transition-colors flex gap-3 items-start">
        <span @class(['w-2 h-2 rounded-full mt-1.5 flex-shrink-0', 'bg-brand-500' => ! $notification->read_at, 'bg-transparent' => $notification->read_at])></span>
        <span class="min-w-0 flex-1">
            <span @class(['block text-sm truncate', 'text-gray-800 font-medium' => ! $notification->read_at, 'text-gray-600' => $notification->read_at])>{{ $notification->data['title'] ?? '' }}</span>
            @if (! empty($notification->data['message']))
                <span @class(['block text-xs text-gray-400 mt-0.5', 'truncate' => $compact, 'line-clamp-2' => ! $compact])>{{ $notification->data['message'] }}</span>
            @endif
        </span>
        <span class="text-xs text-gray-400 flex-shrink-0">{{ $notification->created_at->isoFormat('D MMM') }}</span>
    </button>
</form>
