{{--
    Cession reçue (docs/regles-et-parcours.md, section 5 bis) : le nouveau détenteur vérifie
    l'objet et son numéro, puis accepte (avec sa propre preuve, facultative) ou refuse.
    Ni la preuve de possession ni la description de l'ancien propriétaire ne sont montrées.
--}}
@php
    $t = $transfer;
    $d = $t->declaration;
    $acceptErrors = $errors->getBag('acceptTransfer');
    $inputClass = 'block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500 text-sm';
@endphp

<x-space-layout title="Cession d'un objet" active="mine">
    <div class="max-w-2xl" data-transfer="{{ $t->id }}">
        <a href="{{ route('citizen.mine') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-6">
            <x-lucide name="chevron-left" class="w-4 h-4" /> C'est à moi
        </a>

        <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8">
            <div class="flex items-start gap-4 mb-6">
                <span class="w-12 h-12 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center flex-shrink-0">
                    <x-lucide name="arrow-right-left" class="w-6 h-6" />
                </span>
                <div>
                    <h1 class="text-xl font-bold text-gray-800">{{ $t->from_name }} vous cède un objet</h1>
                    <p class="text-sm text-gray-500 mt-1">Proposée le {{ $t->created_at->isoFormat('D MMMM YYYY') }}</p>
                </div>
            </div>

            <div class="rounded-xl bg-gray-50 border border-gray-100 p-4 mb-6">
                <p class="font-semibold text-gray-800">{{ $d->title }}</p>
                <p class="text-sm text-gray-500">{{ $d->category->label() }}</p>
                <p class="text-sm text-gray-700 mt-2">{{ $d->identifierLabel() }} : <span class="font-mono font-bold">{{ $d->identifier }}</span></p>
            </div>

            @if ($t->isOpen())
                <p class="flex items-start gap-2 p-3 rounded-xl bg-amber-50 border border-amber-100 text-sm text-amber-800 mb-6">
                    <x-lucide name="triangle-alert" class="w-4 h-4 mt-0.5 flex-shrink-0" />
                    <span>
                        Avant d'accepter, vérifiez que ce numéro est bien celui de l'appareil que vous avez reçu
                        ({{ $d->category === \App\Enums\Category::Phone ? 'composez *#06# sur le téléphone' : "regardez dans les paramètres Wi-Fi de l'ordinateur" }}).
                        Vous avez jusqu'au {{ $t->expiresAt()->isoFormat('D MMMM YYYY') }}.
                    </span>
                </p>

                <x-input-error :messages="$acceptErrors->get('transfer')" class="mb-4" />

                <form method="POST" action="{{ route('citizen.transfers.accept', $t) }}" enctype="multipart/form-data" class="space-y-4" data-accept-transfer
                      @submit.prevent="$store.confirm.submit($el, { title: 'Accepter cet objet ?', message: 'Il sera enregistré à votre nom dans C\'est à moi, avec son historique.', confirmLabel: 'Accepter' })">
                    @csrf
                    <div>
                        <x-input-label for="photo" value="Votre preuve de possession (facultatif)" />
                        <p class="text-xs text-gray-400 mt-1">Reçu de vente, photo de l'objet en votre possession... La preuve de l'ancien propriétaire ne vous est pas transmise.</p>
                        <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm text-gray-600">
                        <x-input-error :messages="$acceptErrors->get('photo')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="description" value="Description (facultatif)" />
                        <textarea id="description" name="description" rows="3" maxlength="2000" class="{{ $inputClass }} resize-none"
                                  placeholder="Ex : acheté le 12 décembre, coque noire...">{{ old('description') }}</textarea>
                        <x-input-error :messages="$acceptErrors->get('description')" class="mt-2" />
                    </div>
                    <button type="submit" class="w-full py-3 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold inline-flex items-center justify-center gap-2">
                        <x-lucide name="badge-check" class="w-4 h-4" /> Accepter et l'enregistrer à mon nom
                    </button>
                </form>

                <form method="POST" action="{{ route('citizen.transfers.decline', $t) }}" class="mt-3" data-decline-transfer
                      @submit.prevent="$store.confirm.submit($el, { title: 'Refuser cette cession ?', message: 'L\'objet restera à la personne qui vous le proposait.', confirmLabel: 'Refuser', danger: true })">
                    @csrf
                    <button type="submit" class="w-full py-3 rounded-xl border border-gray-300 text-gray-600 font-semibold hover:bg-gray-50">
                        Refuser : je n'ai pas reçu cet objet
                    </button>
                </form>
            @else
                <p class="flex items-start gap-2 p-4 rounded-xl bg-gray-50 border border-gray-200 text-sm text-gray-700" data-transfer-closed>
                    <x-lucide name="info" class="w-4 h-4 mt-0.5 flex-shrink-0 text-gray-400" />
                    <span>{{ match (true) {
                        $t->isExpired() => "Cette cession a expiré. Si vous avez bien reçu l'objet, demandez à son propriétaire de vous la proposer à nouveau.",
                        $t->status === \App\Enums\TransferStatus::Accepted => "Vous avez accepté cette cession : l'objet est dans votre C'est à moi.",
                        $t->status === \App\Enums\TransferStatus::Declined => 'Vous avez refusé cette cession.',
                        default => 'Cette cession a été annulée par la personne qui vous la proposait.',
                    } }}</span>
                </p>
            @endif
        </section>
    </div>
</x-space-layout>
