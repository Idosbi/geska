<?php

namespace App\Services;

use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Models\User;

/**
 * Demande de suppression de compte (docs/regles-et-parcours.md, section 11) :
 * le citoyen demande, l'admin valide (mini-admin). Demande impossible tant que :
 * - une restitution est en cours ;
 * - le citoyen a déclaré un objet trouvé qui n'a pas encore été restitué.
 */
final class AccountDeletion
{
    /**
     * Raisons qui empêchent la demande (vide = demande possible).
     *
     * @return list<string>
     */
    public function blockers(User $user): array
    {
        $blockers = [];

        if ($user->declarations()->where('status', DeclarationStatus::InProgress)->exists()) {
            $blockers[] = 'Une restitution est en cours : terminez-la avec l\'autre partie avant de supprimer votre compte.';
        }

        $unreturnedFound = $user->declarations()
            ->ofType(DeclarationType::Found)
            ->where('status', DeclarationStatus::Found)
            ->count();
        if ($unreturnedFound) {
            $blockers[] = $unreturnedFound > 1
                ? "Vous avez déclaré {$unreturnedFound} objets trouvés qui n'ont pas encore été restitués à leur propriétaire."
                : "Vous avez déclaré un objet trouvé qui n'a pas encore été restitué à son propriétaire.";
        }

        return $blockers;
    }

    public function request(User $user): void
    {
        $user->forceFill(['deletion_requested_at' => now()])->save();
    }

    public function cancel(User $user): void
    {
        $user->forceFill(['deletion_requested_at' => null])->save();
    }
}
