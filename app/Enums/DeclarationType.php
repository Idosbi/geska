<?php

namespace App\Enums;

/**
 * Type de déclaration (section 4) :
 * - Lost  : j'ai perdu un objet
 * - Found : j'ai trouvé un objet
 * - Mine  : fiche de propriété ("C'est à moi") d'un objet que je possède
 */
enum DeclarationType: string
{
    case Lost = 'lost';
    case Found = 'found';
    case Mine = 'mine';

    public function label(): string
    {
        return match ($this) {
            self::Lost => 'Objet perdu',
            self::Found => 'Objet trouvé',
            self::Mine => "C'est à moi",
        };
    }

    /** Statut d'une déclaration à sa création */
    public function initialStatus(): DeclarationStatus
    {
        return match ($this) {
            self::Lost => DeclarationStatus::Searching,
            self::Found => DeclarationStatus::Found,
            self::Mine => DeclarationStatus::Owned,
        };
    }

    /** @return list<DeclarationStatus> statuts possibles pour ce type */
    public function allowedStatuses(): array
    {
        return match ($this) {
            self::Lost => [DeclarationStatus::Searching, DeclarationStatus::Found, DeclarationStatus::InProgress, DeclarationStatus::Returned],
            self::Found => [DeclarationStatus::Found, DeclarationStatus::InProgress, DeclarationStatus::Returned],
            self::Mine => [DeclarationStatus::Owned, DeclarationStatus::Lost],
        };
    }
}
