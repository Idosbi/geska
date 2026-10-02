{{-- Page ou objet introuvable : lien vers une déclaration supprimée, ancienne notification, adresse mal saisie --}}
<x-error-page code="404" title="Page introuvable" icon="search-x">
    <p>Cette page n'existe pas, ou n'existe plus.</p>
    <p class="text-sm text-gray-500">S'il s'agissait d'un objet, sa déclaration a peut-être été supprimée, ou l'objet a déjà été rendu à son propriétaire.</p>

    <x-slot:actions>
        @include('errors.partials.actions')
    </x-slot:actions>
</x-error-page>
