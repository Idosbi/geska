{{-- Résultat d'une vérification de numéro (App\Services\VerificationResult) --}}
@props(['result'])

@php $style = $result->classes(); @endphp

<div {{ $attributes->class(['rounded-xl p-5 border flex items-start gap-4', $style['box']]) }} data-verification="{{ $result->outcome->value }}">
    <div class="w-12 h-12 rounded-full flex items-center justify-center flex-shrink-0 {{ $style['badge'] }}">
        <x-lucide :name="$result->icon()" :class="'w-6 h-6 '.$style['icon']" />
    </div>
    <div>
        <p class="font-bold {{ $style['title'] }}">{{ $result->title() }}</p>
        <p class="text-sm text-gray-600 mt-1">{{ $result->message() }}</p>
        {{ $slot }}
    </div>
</div>
