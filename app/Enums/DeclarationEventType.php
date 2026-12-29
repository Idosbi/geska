<?php

namespace App\Enums;

/**
 * Événements de l'historique d'un objet (docs/regles-et-parcours.md, section 5).
 */
enum DeclarationEventType: string
{
    case Declared = 'declared';                          // création de la déclaration
    case MarkedFound = 'marked_found';                   // "Je l'ai retrouvé"
    case LostAgain = 'lost_again';                       // "Je l'ai perdu" (remis à perdu)
    case RegisteredAsMine = 'registered_as_mine';        // enregistré dans C'est à moi après avoir été retrouvé
    case MatchFound = 'match_found';                     // correspondance trouvée
    case RestitutionStarted = 'restitution_started';
    case RestitutionConfirmed = 'restitution_confirmed'; // le propriétaire a confirmé avoir récupéré son objet
    case RestitutionCompleted = 'restitution_completed';
    case EditedByAdmin = 'edited_by_admin';              // corrigé par l'équipe GesKa (mini-admin)
    case RestitutionCancelled = 'restitution_cancelled'; // restitution bloquée annulée par l'équipe
    case RestitutionClosedByAdmin = 'restitution_closed_by_admin'; // restitution bloquée clôturée par l'équipe
    case Verified = 'verified';                          // numéro vérifié par quelqu'un d'autre (section 8)
    case OwnershipTransferred = 'ownership_transferred'; // fiche C'est à moi cédée à un autre compte (section 5 bis)

    public function icon(): string
    {
        return match ($this) {
            self::Declared => 'file-plus',
            self::MarkedFound => 'circle-check',
            self::LostAgain => 'search-x',
            self::RegisteredAsMine => 'badge-check',
            self::MatchFound => 'sparkles',
            self::RestitutionStarted => 'handshake',
            self::RestitutionConfirmed => 'check',
            self::RestitutionCompleted => 'party-popper',
            self::EditedByAdmin => 'pencil',
            self::RestitutionCancelled => 'circle-x',
            self::RestitutionClosedByAdmin => 'gavel',
            self::Verified => 'eye',
            self::OwnershipTransferred => 'arrow-right-left',
        };
    }
}
