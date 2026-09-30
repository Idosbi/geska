{{--
    Formulaire de vérification d'un numéro (docs/regles-et-parcours.md, section 8) :
    type d'objet + numéro exact. Le libellé et l'exemple du champ suivent la
    catégorie choisie (Alpine). Envoi en GET vers $action.

    <x-verify-form :action="route('verify')" />                 carte claire (Vérifier, Vue d'ensemble)
    <x-verify-form :action="route('verify')" variant="hero" />  barre arrondie du hero de l'accueil

    error : message d'erreur du numéro, quand la page le passe directement
            (vue rendue avec ->withErrors(), invisible des composants)
--}}
@props(['action', 'variant' => 'card', 'error' => null])

@use('App\Enums\Category')

@php
    $fields = collect(Category::cases())->mapWithKeys(fn (Category $c) => [
        $c->value => ['label' => $c->identifierLabel(), 'placeholder' => $c->identifierPlaceholder()],
    ]);
    $selected = old('category', request('category', Category::Phone->value));
    $selected = $fields->has($selected) ? $selected : Category::Phone->value;
    $isHero = $variant === 'hero';
@endphp

<form method="GET" action="{{ $action }}" x-data="{ category: @js($selected), fields: @js($fields) }"
      {{ $attributes->class(['w-full']) }}>
    @if ($isHero)
        <label for="verify-identifier-hero" class="block text-xs font-bold uppercase tracking-wider text-white/60 mb-2 ml-4" x-text="fields[category].label">IMEI</label>
        <div class="flex flex-col sm:flex-row sm:items-center gap-2 bg-white rounded-2xl sm:rounded-full p-2 sm:p-1.5 shadow-2xl">
            <label class="sr-only" for="verify-category-hero">Type d'objet</label>
            <select id="verify-category-hero" name="category" x-model="category"
                    class="sm:w-44 h-12 border-0 bg-gray-50 rounded-xl sm:rounded-full text-sm text-gray-700 focus:ring-2 focus:ring-brand-500/30">
                @foreach (Category::cases() as $category)
                    <option value="{{ $category->value }}" @selected($selected === $category->value)>{{ $category->label() }}</option>
                @endforeach
            </select>
            <input id="verify-identifier-hero" type="text" name="identifier" value="{{ request('identifier') }}" required maxlength="64" autocomplete="off"
                   x-bind:placeholder="fields[category].placeholder"
                   class="flex-1 min-w-0 h-12 border-0 bg-gray-50 rounded-xl sm:rounded-full text-sm focus:ring-2 focus:ring-brand-500/30">
            <button type="submit" class="h-12 px-6 rounded-xl sm:rounded-full bg-gradient-to-br from-brand-500 to-brand-600 text-white font-semibold text-sm inline-flex items-center justify-center gap-2 hover:shadow-lg hover:shadow-brand-500/30 transition">
                <x-lucide name="search-check" class="w-4 h-4" /> Vérifier
            </button>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <x-input-label for="verify-category" value="Type d'objet" />
                <select id="verify-category" name="category" x-model="category"
                        class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @foreach (Category::cases() as $category)
                        <option value="{{ $category->value }}" @selected($selected === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="verify-identifier" class="block font-medium text-sm text-gray-700" x-text="fields[category].label">IMEI</label>
                <x-text-input id="verify-identifier" name="identifier" class="block mt-1 w-full" :value="request('identifier')"
                              x-bind:placeholder="fields[category].placeholder" required maxlength="64" autocomplete="off" />
            </div>
            <div class="flex items-end">
                <x-primary-button class="w-full">
                    <x-lucide name="search-check" class="w-4 h-4" /> Vérifier
                </x-primary-button>
            </div>
        </div>
    @endif
    <x-input-error :messages="$error ?? $errors->get('identifier')" @class(['mt-3', 'ml-4 text-red-300' => $isHero]) />
</form>
