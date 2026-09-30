<?php

namespace App\Services;

/** Résultat d'une vérification de numéro (docs/regles-et-parcours.md, section 8) */
enum VerificationOutcome: string
{
    case Flagged = 'flagged';            // déclaré perdu ou trouvé
    case OwnedByOther = 'owned_by_other'; // fiche C'est à moi de quelqu'un d'autre
    case Owner = 'owner';                 // ma propre fiche C'est à moi
    case Unknown = 'unknown';             // aucune déclaration
}
