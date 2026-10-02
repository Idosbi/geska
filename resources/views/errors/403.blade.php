{{--
    Accès refusé : espace d'un autre rôle (EnsureRole), objet d'un autre compte
    (DeclarationPolicy), ou lien de conversation d'un visiteur dont la signature
    n'est pas valide (docs/regles-et-parcours.md, section 9).
--}}
@php $badLink = $exception instanceof \Illuminate\Routing\Exceptions\InvalidSignatureException; @endphp

<x-error-page code="403" :title="$badLink ? 'Lien non valide' : 'Accès refusé'" :icon="$badLink ? 'link-2-off' : 'lock'">
    @if ($badLink)
        <p>Ce lien est incomplet ou a été modifié : il ne permet pas d'ouvrir la conversation.</p>
        <p class="text-sm text-gray-500">Ouvrez le lien depuis le dernier email reçu de GesKa, sans le modifier. Chaque lien ne donne accès qu'à votre conversation.</p>
    @else
        <p>Vous n'avez pas accès à cette page.</p>
        <p class="text-sm text-gray-500">
            @auth
                Elle appartient à un autre compte, ou à un espace qui n'est pas le vôtre.
            @else
                Connectez-vous avec le compte concerné pour y accéder.
            @endauth
        </p>
    @endif

    <x-slot:actions>
        @include('errors.partials.actions')
    </x-slot:actions>
</x-error-page>
