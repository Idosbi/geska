{{--
    Fenêtre de confirmation globale (store Alpine "confirm", resources/js/app.js).
    Incluse une fois dans le layout. Échap ou clic sur le fond = Annuler.
    Pour un objet : encadré avec son nom et son numéro en gras.
--}}
<div x-data x-show="$store.confirm.open" x-transition.opacity style="display: none"
     class="fixed inset-0 z-[90] flex items-center justify-center p-4 bg-gray-900/60"
     role="dialog" aria-modal="true" aria-labelledby="confirm-dialog-title"
     @click.self="$store.confirm.close(false)" @keydown.escape.window="$store.confirm.open && $store.confirm.close(false)">
    <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full p-6">
        <div class="flex items-start gap-4 mb-6">
            <div class="w-11 h-11 rounded-full flex items-center justify-center flex-shrink-0"
                 :class="$store.confirm.danger ? 'bg-red-100' : 'bg-amber-100'">
                <x-lucide name="triangle-alert" class="w-5 h-5 text-red-600" x-show="$store.confirm.danger" />
                <x-lucide name="circle-help" class="w-5 h-5 text-amber-600" x-show="! $store.confirm.danger" />
            </div>
            <div class="min-w-0">
                <h3 id="confirm-dialog-title" class="text-lg font-bold text-gray-800" x-text="$store.confirm.title"></h3>
                <p class="text-sm text-gray-500 mt-1" x-text="$store.confirm.message"></p>
            </div>
        </div>

        <template x-if="$store.confirm.subject">
            <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-3 mb-6">
                <p class="font-semibold text-gray-800 truncate" x-text="$store.confirm.subject.name"></p>
                <p class="text-sm text-gray-500 mt-0.5">
                    <template x-if="$store.confirm.subject.idValue">
                        <span><span x-text="$store.confirm.subject.idLabel + ' : '"></span><span class="font-mono font-bold text-gray-800" x-text="$store.confirm.subject.idValue"></span></span>
                    </template>
                    <template x-if="! $store.confirm.subject.idValue">
                        <span>Aucun numéro renseigné</span>
                    </template>
                </p>
            </div>
        </template>

        <div class="flex gap-3">
            <button type="button" @click="$store.confirm.close(false)"
                    class="flex-1 py-2.5 rounded-xl border border-gray-300 text-gray-600 font-semibold hover:bg-gray-50 transition-colors">
                Annuler
            </button>
            <button type="button" @click="$store.confirm.close(true)" x-text="$store.confirm.confirmLabel"
                    class="flex-1 py-2.5 rounded-xl text-white font-semibold transition-colors"
                    :class="$store.confirm.danger ? 'bg-red-600 hover:bg-red-700' : 'bg-gradient-to-br from-brand-500 to-brand-600 hover:shadow-lg'"></button>
        </div>
    </div>
</div>
