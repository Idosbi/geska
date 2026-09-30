{{-- Vue d'ensemble de l'espace citoyen (docs/regles-et-parcours.md, section 12) --}}
@use('App\Enums\Category')
<x-space-layout title="Vue d'ensemble" active="overview">
    @php
        $statCards = [
            ['key' => 'lost', 'label' => 'Objets perdus', 'icon' => 'search', 'route' => 'citizen.lost', 'box' => 'bg-red-100', 'color' => 'text-red-600'],
            ['key' => 'mine', 'label' => "C'est à moi", 'icon' => 'badge-check', 'route' => 'citizen.mine', 'box' => 'bg-blue-100', 'color' => 'text-blue-600'],
            ['key' => 'found', 'label' => 'Objets trouvés', 'icon' => 'package-check', 'route' => 'citizen.found', 'box' => 'bg-green-100', 'color' => 'text-green-600'],
            ['key' => 'returned', 'label' => 'Objets restitués', 'icon' => 'handshake', 'route' => 'citizen.returned', 'box' => 'bg-amber-100', 'color' => 'text-amber-600'],
        ];
        // Libellé et exemple du champ numéro selon la catégorie (mis à jour par Alpine)
        $identifierFields = collect(Category::cases())->mapWithKeys(fn (Category $c) => [
            $c->value => ['label' => $c->identifierLabel(), 'placeholder' => $c->identifierPlaceholder()],
        ]);
        $selectedCategory = old('category', request('category', Category::Phone->value));
    @endphp

    {{-- Profil (pas d'email ici : il n'apparaît que sur Mon profil) --}}
    <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 flex flex-col md:flex-row items-center gap-6">
        <x-avatar :user="$user" class="w-24 h-24 text-3xl" />
        <div class="text-center md:text-left">
            <p class="text-2xl font-bold text-gray-800">{{ $user->name }}</p>
            <p class="text-sm text-gray-400 mt-1">Membre depuis {{ $user->created_at->isoFormat('MMMM YYYY') }}</p>
        </div>
    </div>

    {{-- Vérification rapide d'un numéro --}}
    <section class="bg-white rounded-2xl shadow-lg p-6 md:p-8 mb-8"
             x-data="{ category: @js($selectedCategory), fields: @js($identifierFields) }">
        <h2 class="text-xl font-bold text-gray-800">Vérifier un objet</h2>
        <p class="text-sm text-gray-500 mt-1 mb-6">Vérifiez si un objet a été déclaré perdu ou volé, par son numéro exact.</p>

        <form method="GET" action="{{ route('citizen.home') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <x-input-label for="verify-category" value="Type d'objet" />
                <select id="verify-category" name="category" x-model="category"
                        class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @foreach (Category::cases() as $category)
                        <option value="{{ $category->value }}" @selected($selectedCategory === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="verify-identifier" class="block font-medium text-sm text-gray-700" x-text="fields[category].label">IMEI</label>
                <x-text-input id="verify-identifier" name="identifier" class="block mt-1 w-full" :value="request('identifier')"
                              x-bind:placeholder="fields[category].placeholder" required />
            </div>
            <div class="flex items-end">
                <x-primary-button class="w-full">
                    <x-lucide name="search-check" class="w-4 h-4" /> Vérifier
                </x-primary-button>
            </div>
        </form>
        <x-input-error :messages="$errors->get('identifier')" class="mt-3" />

        @if ($result)
            @php $style = $result->classes(); @endphp
            <div class="mt-6 rounded-xl p-5 border flex items-start gap-4 {{ $style['box'] }}" data-verification="{{ $result->outcome->value }}">
                <div class="w-12 h-12 rounded-full flex items-center justify-center flex-shrink-0 {{ $style['badge'] }}">
                    <x-lucide :name="$result->icon()" :class="'w-6 h-6 '.$style['icon']" />
                </div>
                <div>
                    <p class="font-bold {{ $style['title'] }}">{{ $result->title() }}</p>
                    <p class="text-sm text-gray-600 mt-1">{{ $result->message() }}</p>
                </div>
            </div>
        @endif
    </section>

    {{-- Compteurs --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
        @foreach ($statCards as $card)
            <a href="{{ route($card['route']) }}" class="bg-white rounded-2xl shadow-lg p-6 hover:shadow-xl transition-shadow flex items-center gap-4">
                <div class="w-14 h-14 rounded-xl flex items-center justify-center {{ $card['box'] }}">
                    <x-lucide :name="$card['icon']" :class="'w-7 h-7 '.$card['color']" />
                </div>
                <div>
                    <div class="text-3xl font-bold text-gray-800" data-count="{{ $card['key'] }}">{{ $counts[$card['key']] }}</div>
                    <div class="text-gray-500">{{ $card['label'] }}</div>
                </div>
            </a>
        @endforeach
    </div>

    <div class="my-8">
        <a href="{{ route('citizen.declare') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white font-medium text-sm hover:shadow-lg hover:shadow-brand-500/30 transition">
            <x-lucide name="plus" class="w-4 h-4" /> Nouvelle déclaration
        </a>
    </div>

    {{-- Notifications récentes --}}
    <section class="bg-white rounded-2xl shadow-lg py-4">
        <h2 class="text-lg font-bold text-gray-800 px-6 mb-2">Notifications récentes</h2>
        @forelse ($recentNotifications as $notification)
            <x-notification-item :notification="$notification" compact />
        @empty
            <div class="text-center py-8 text-gray-400">
                <x-lucide name="bell-off" class="w-8 h-8 mx-auto mb-2 opacity-50" />
                <p class="text-sm">Aucune notification pour le moment</p>
            </div>
        @endforelse
    </section>
</x-space-layout>
