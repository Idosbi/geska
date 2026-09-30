{{-- Photo de profil, ou initiales sur fond orange : <x-avatar :user="$user" class="w-9 h-9 text-xs" /> --}}
@props(['user'])
<div {{ $attributes->merge(['class' => 'rounded-full bg-gradient-to-br from-amber-400 to-amber-600 flex items-center justify-center flex-shrink-0 text-white font-bold overflow-hidden']) }}>
    @if ($user->avatar_path)
        <img src="{{ asset('storage/'.$user->avatar_path) }}" alt="" class="w-full h-full object-cover">
    @else
        {{ $user->initials }}
    @endif
</div>
