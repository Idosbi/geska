<?php

namespace App\Policies;

use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Models\Declaration;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Ce qu'un utilisateur peut faire d'une déclaration (docs/regles-et-parcours.md,
 * section 4). Appliqué côté serveur ; les vues n'affichent que les actions permises.
 */
class DeclarationPolicy
{
    /**
     * La déclaration d'un autre compte répond « introuvable » (404), jamais « accès
     * refusé » : on ne confirme pas qu'elle existe (docs/regles-et-parcours.md, section 16).
     */
    public function view(User $user, Declaration $declaration): Response
    {
        return $declaration->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Suppression par son auteur, sauf :
     * - pendant ou après une restitution (statut verrouillé) ;
     * - fiche "C'est à moi" d'un objet actuellement déclaré perdu (preuve de propriété).
     */
    public function delete(User $user, Declaration $declaration): Response
    {
        if ($declaration->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return ! $declaration->status->isLocked()
            && ! ($declaration->type === DeclarationType::Mine && $declaration->status === DeclarationStatus::Lost)
            ? Response::allow()
            : Response::deny();
    }
}
