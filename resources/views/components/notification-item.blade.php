{{-- Une notification (cloche ou Vue d'ensemble) : l'ouvrir la marque comme lue puis mène à son lien --}}
@props(['notification', 'compact' => false])
@php
    // Alerte urgente (objet perdu ou volé dont le numéro vient d'être vérifié) : en rouge tant qu'elle n'est pas lue
    $urgent = ! empty($notification->data['urgent']) && ! $notification->read_at;
@endphp
<form method="POST" action="{{ route('notifications.open', $notification->id) }}" @if ($urgent) data-urgent @endif>
    @csrf
    <button type="submit" @class(['w-full text-left px-4 py-3 transition-colors flex gap-3 items-start', 'hover:bg-gray-50' => ! $urgent, 'bg-red-50 hover:bg-red-100' => $urgent])>
        <span @class(['w-2 h-2 rounded-full mt-1.5 flex-shrink-0', 'bg-red-500' => $urgent, 'bg-brand-500' => ! $urgent && ! $notification->read_at, 'bg-transparent' => $notification->read_at])></span>
        <span class="min-w-0 flex-1">
            <span @class(['block text-sm truncate', 'text-red-700 font-semibold' => $urgent, 'text-gray-800 font-medium' => ! $urgent && ! $notification->read_at, 'text-gray-600' => $notification->read_at])>{{ $notification->data['title'] ?? '' }}</span>
            @if (! empty($notification->data['message']))
                <span @class(['block text-xs text-gray-400 mt-0.5', 'truncate' => $compact, 'line-clamp-2' => ! $compact])>{{ $notification->data['message'] }}</span>
            @endif
        </span>
        <span class="text-xs text-gray-400 flex-shrink-0">{{ $notification->created_at->isoFormat('D MMM') }}</span>
    </button>
</form>
