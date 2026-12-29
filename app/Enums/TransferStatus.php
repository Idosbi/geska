<?php

namespace App\Enums;

/** Cession d'un objet C'est à moi (docs/regles-et-parcours.md, section 5 bis) */
enum TransferStatus: string
{
    case Pending = 'pending';     // proposée, le nouveau détenteur n'a pas encore répondu
    case Accepted = 'accepted';   // acceptée : la fiche est à lui
    case Declined = 'declined';   // refusée par le nouveau détenteur
    case Cancelled = 'cancelled'; // annulée par le propriétaire

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Accepted => 'Acceptée',
            self::Declined => 'Refusée',
            self::Cancelled => 'Annulée',
        };
    }
}
