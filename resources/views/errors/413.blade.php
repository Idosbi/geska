{{--
    Envoi trop lourd pour le serveur (post_max_size de PHP) : en pratique une photo
    prise directement avec un téléphone. Une photo de plus de 2 Mo mais sous cette
    limite est refusée plus tôt, dans le formulaire, avec un message de validation.
--}}
@php $maxMb = round(config('geska.photo_max_kb') / 1024); @endphp

<x-error-page code="413" title="Photo trop lourde" icon="image-off">
    <p>Le fichier envoyé est trop volumineux : rien n'a été enregistré.</p>
    <p class="text-sm text-gray-500">Choisissez une photo de moins de {{ $maxMb }} Mo. Sur téléphone, une capture d'écran de la photo, ou la même photo en qualité réduite, suffit.</p>

    <x-slot:actions>
        <a href="{{ url()->previous() }}" data-retry
           class="px-5 py-3 rounded-xl bg-gradient-to-br from-brand-500 to-brand-600 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 hover:shadow-lg hover:shadow-brand-500/30 transition">
            <x-lucide name="arrow-left" class="w-4 h-4" /> Revenir au formulaire
        </a>
        <a href="{{ route('home') }}" class="px-5 py-3 rounded-xl border border-gray-300 text-gray-700 text-sm font-semibold inline-flex items-center justify-center gap-2 hover:bg-gray-50 transition-colors">
            <x-lucide name="house" class="w-4 h-4" /> Accueil
        </a>
    </x-slot:actions>
</x-error-page>
