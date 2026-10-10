{{--
    Lien de conversation d'un visiteur dont la signature n'est pas valide
    (docs/regles-et-parcours.md, section 9), ou action refusée sur son propre objet
    (ex. supprimer pendant une restitution). L'espace d'un autre rôle et l'objet d'un
    autre compte répondent 404, pas 403 : on ne confirme pas qu'ils existent (section 16).
--}}
@php $badLink = $exception instanceof \Illuminate\Routing\Exceptions\InvalidSignatureException; @endphp

<x-error-page code="403" :title="$badLink ? 'Lien non valide' : 'Action non autorisée'" :icon="$badLink ? 'link-2-off' : 'lock'">
    @if ($badLink)
        <p>Ce lien est incomplet ou a été modifié : il ne permet pas d'ouvrir la conversation.</p>
        <p class="text-sm text-gray-500">Ouvrez le lien depuis le dernier email reçu de GesKa, sans le modifier. Chaque lien ne donne accès qu'à votre conversation.</p>
    @else
        <p>Cette action n'est pas possible pour le moment.</p>
        <p class="text-sm text-gray-500">Par exemple, un objet ne peut pas être supprimé pendant ou après une restitution.</p>
    @endif

    <x-slot:actions>
        @include('errors.partials.actions')
    </x-slot:actions>
</x-error-page>
