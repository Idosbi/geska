<?php

namespace App\Enums;

/**
 * Statut d'une déclaration. Les statuts autorisés dépendent du type :
 * voir DeclarationType::allowedStatuses() et la section 4 des règles.
 */
enum DeclarationStatus: string
{
    case Searching = 'searching';   // perte : recherché
    case Found = 'found';           // perte retrouvée par son propriétaire, ou objet trouvé disponible
    case InProgress = 'in_progress'; // restitution en cours
    case Returned = 'returned';     // restitution terminée
    case Owned = 'owned';           // fiche C'est à moi : active
    case Lost = 'lost';             // fiche C'est à moi : objet actuellement déclaré perdu

    /** Libellé du badge, qui dépend aussi du type de la déclaration */
    public function label(DeclarationType $type): string
    {
        return match ($this) {
            self::Searching => 'Recherché',
            self::Found => $type === DeclarationType::Lost ? 'Retrouvé' : 'Trouvé',
            self::InProgress => 'Restitution en cours',
            self::Returned => 'Restitué',
            self::Owned => 'À moi',
            self::Lost => 'Perdu',
        };
    }

    /** Plus aucune modification ni suppression par l'auteur (restitution) */
    public function isLocked(): bool
    {
        return in_array($this, [self::InProgress, self::Returned], true);
    }
}
