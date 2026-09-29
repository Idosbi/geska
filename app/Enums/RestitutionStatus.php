<?php

namespace App\Enums;

/** Restitution à double validation (section 7) */
enum RestitutionStatus: string
{
    case Pending = 'pending';     // au moins une partie n'a pas encore confirmé
    case Completed = 'completed'; // les deux parties ont confirmé la remise
}
