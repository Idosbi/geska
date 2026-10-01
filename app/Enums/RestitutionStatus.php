<?php

namespace App\Enums;

/** Restitution, confirmée par le seul propriétaire de la perte (section 7) */
enum RestitutionStatus: string
{
    case Pending = 'pending';     // le propriétaire n'a pas encore confirmé avoir récupéré son objet
    case Completed = 'completed'; // il a confirmé (ou l'équipe a clôturé à sa place)
}
