<?php

namespace App\Services;

use App\Enums\Category;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Models\Declaration;
use App\Models\User;
use App\Support\Identifier;

/**
 * Vérification d'un numéro (IMEI, adresse MAC, numéro de pièce) — tableau de
 * bord et site public (docs/regles-et-parcours.md, section 8) :
 * - numéro EXACT uniquement (normalisé), jamais un fragment ;
 * - un signalement perdu/trouvé l'emporte toujours sur une fiche C'est à moi.
 */
final class IdentifierVerification
{
    /** Pertes et objets trouvés encore "ouverts" : les seuls à signaler */
    private const FLAGGING_STATUSES = [
        DeclarationType::Lost->value => [DeclarationStatus::Searching, DeclarationStatus::InProgress],
        DeclarationType::Found->value => [DeclarationStatus::Found, DeclarationStatus::InProgress],
    ];

    public function verify(Category $category, string $identifier, ?User $viewer = null): VerificationResult
    {
        $identifier = Identifier::normalize($category, $identifier);

        $candidates = Declaration::query()
            ->where('category', $category)
            ->where('identifier', $identifier)
            ->latest()
            ->get();

        $flagged = $candidates->first(function (Declaration $d) {
            $statuses = self::FLAGGING_STATUSES[$d->type->value] ?? [];

            return in_array($d->status, $statuses, true);
        });
        if ($flagged) {
            return new VerificationResult(VerificationOutcome::Flagged, $category, $flagged, $viewer);
        }

        // Numéro enregistré par plusieurs comptes (anciennes données) : le premier enregistrement fait foi
        $owned = $candidates->sortBy('id')->first(fn (Declaration $d) => $d->type === DeclarationType::Mine && $d->status === DeclarationStatus::Owned);
        if ($owned) {
            $isViewersOwn = $viewer && $owned->user_id === $viewer->id;

            return new VerificationResult($isViewersOwn ? VerificationOutcome::Owner : VerificationOutcome::OwnedByOther, $category, $owned, $viewer);
        }

        return new VerificationResult(VerificationOutcome::Unknown, $category, viewer: $viewer);
    }
}
