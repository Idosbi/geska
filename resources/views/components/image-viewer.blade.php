{{-- Visionneuse plein écran (store Alpine "viewer") : clic n'importe où ou Échap pour fermer --}}
<div x-data x-show="$store.viewer.url" x-transition.opacity style="display: none"
     class="fixed inset-0 z-[95] bg-gray-900/90 flex items-center justify-center p-4 cursor-zoom-out"
     @click="$store.viewer.close()" @keydown.escape.window="$store.viewer.close()">
    <img :src="$store.viewer.url" alt="" class="max-w-full max-h-full object-contain rounded-lg shadow-2xl">
    <button type="button" class="absolute top-4 right-4 p-2 rounded-full bg-white/10 hover:bg-white/20 text-white" aria-label="Fermer">
        <x-lucide name="x" class="w-6 h-6" />
    </button>
</div>
