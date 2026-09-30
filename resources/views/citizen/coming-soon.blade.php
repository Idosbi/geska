{{-- Page provisoire : chaque entrée du menu est remplacée par sa vraie page au fil des étapes --}}
<x-space-layout :title="$title" :active="$active">
    <div class="max-w-xl mx-auto text-center bg-white rounded-2xl shadow-lg p-10">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-brand-100 flex items-center justify-center mb-4">
            <x-lucide name="hammer" class="w-7 h-7 text-brand-600" />
        </div>
        <h2 class="text-lg font-bold text-gray-800">Bientôt disponible</h2>
        <p class="text-gray-500 mt-1">La page « {{ $title }} » est en cours de construction.</p>
    </div>
</x-space-layout>
