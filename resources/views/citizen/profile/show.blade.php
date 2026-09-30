{{--
    Mon profil (docs/regles-et-parcours.md, section 11) : seul endroit de l'espace
    où l'email apparaît. Email et téléphone en lecture seule, modifiables dans
    "Gérer mon compte". La photo se change directement ici.
--}}
@php
    $phone = $user->phone ? $user->phone.($user->phone_is_whatsapp ? ' (WhatsApp)' : '') : '—';
    $rows = [
        ['icon' => 'mail', 'label' => 'Adresse email', 'value' => $user->email, 'account' => true],
        ['icon' => 'map-pin', 'label' => 'Ville', 'value' => $user->city ?: '—', 'account' => false],
        ['icon' => 'phone', 'label' => 'Téléphone', 'value' => $phone, 'account' => true],
        ['icon' => 'calendar', 'label' => 'Membre depuis', 'value' => $user->created_at->isoFormat('MMMM YYYY'), 'account' => false],
    ];
@endphp

<x-space-layout title="Mon profil">
    <div class="max-w-md mx-auto bg-white rounded-2xl shadow-lg overflow-hidden">
        <div class="h-24 bg-gradient-to-r from-amber-400 to-brand-500"></div>

        <div class="px-6 pb-8 -mt-12 text-center">
            <x-avatar :user="$user" class="w-24 h-24 text-3xl mx-auto ring-4 ring-white" />
            <h2 class="mt-4 text-2xl font-bold text-gray-800">{{ $user->name }}</h2>

            <div class="mt-6 space-y-3 text-left">
                @foreach ($rows as $row)
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-gray-50">
                        <div class="w-9 h-9 rounded-lg bg-brand-100 flex items-center justify-center flex-shrink-0">
                            <x-lucide :name="$row['icon']" class="w-4 h-4 text-brand-600" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs text-gray-400">{{ $row['label'] }}</div>
                            <div class="text-sm font-medium text-gray-800 truncate">{{ $row['value'] }}</div>
                        </div>
                        @if ($row['account'])
                            <a href="{{ route('citizen.account') }}" class="text-xs font-medium text-brand-600 hover:underline flex-shrink-0">Modifier</a>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-3">
                {{-- Photo : envoyée dès qu'elle est choisie, après confirmation --}}
                <form method="POST" action="{{ route('citizen.profile.avatar') }}" enctype="multipart/form-data">
                    @csrf
                    <label for="avatar" class="w-full cursor-pointer py-3 rounded-xl border border-gray-300 hover:border-brand-400 hover:text-brand-600 transition-all inline-flex items-center justify-center gap-2 text-gray-600 font-semibold">
                        <x-lucide name="camera" class="w-4 h-4" /> Changer la photo
                    </label>
                    <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only"
                           @change="if (await $store.confirm.ask({
                               title: 'Changer la photo de profil ?',
                               message: '« ' + $el.files[0].name + ' » remplacera votre photo actuelle.',
                               confirmLabel: 'Changer la photo',
                           })) { $el.form.submit() } else { $el.value = '' }">
                </form>

                <a href="{{ route('citizen.profile.edit') }}"
                   class="py-3 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold inline-flex items-center justify-center gap-2 hover:shadow-lg">
                    <x-lucide name="pencil" class="w-4 h-4" /> Modifier mon profil
                </a>
            </div>
            <p class="mt-3 text-xs text-gray-400">Photo : JPG, PNG ou WebP, 2 Mo maximum.</p>
            <x-input-error :messages="$errors->get('avatar')" class="mt-2" />
        </div>
    </div>
</x-space-layout>
