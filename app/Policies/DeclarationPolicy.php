<?php

namespace App\Policies;

use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Models\Declaration;
use App\Models\User;

/**
 * Ce qu'un utilisateur peut faire d'une déclaration (docs/regles-et-parcours.md,
 * section 4). Appliqué côté serveur ; les vues n'affichent que les actions permises.
 */
class DeclarationPolicy
{
    public function view(User $user, Declaration $declaration): bool
    {
        return $declaration->user_id === $user->id;
    }

    /**
     * Suppression par son auteur, sauf :
     * - pendant ou après une restitution (statut verrouillé) ;
     * - fiche "C'est à moi" d'un objet actuellement déclaré perdu (preuve de propriété).
     */
    public function delete(User $user, Declaration $declaration): bool
    {
        return $declaration->user_id === $user->id
            && ! $declaration->status->isLocked()
            && ! ($declaration->type === DeclarationType::Mine && $declaration->status === DeclarationStatus::Lost);
    }
}
