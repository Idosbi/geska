<?php

namespace App\Services;

use App\Enums\Category;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Models\Declaration;
use App\Models\User;
use App\Support\Identifier;
use Illuminate\Support\Collection;

/**
 * Vérification d'un numéro (IMEI, adresse MAC, numéro de pièce) — tableau de
 * bord et site public (docs/regles-et-parcours.md, section 8) :
 * - numéro EXACT uniquement (normalisé), jamais un fragment ;
 * - un signalement perdu/trouvé l'emporte toujours sur une fiche C'est à moi ;
 * - une perte en cours l'emporte sur un objet trouvé, même déclaré après elle : sinon
 *   il suffirait de déclarer « trouvé » un objet volé pour qu'il ne soit plus signalé.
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

        $open = $candidates->filter(function (Declaration $d) {
            $statuses = self::FLAGGING_STATUSES[$d->type->value] ?? [];

            return in_array($d->status, $statuses, true);
        });
        // Sauf pour l'auteur de la perte : lui doit voir que quelqu'un a trouvé son objet
        $flagged = $open->first(fn (Declaration $d) => $d->type === DeclarationType::Lost && $d->user_id !== $viewer?->id)
            ?? $open->firstWhere('type', DeclarationType::Found)
            ?? $open->first();
        if ($flagged) {
            return new VerificationResult(VerificationOutcome::Flagged, $category, $flagged, $viewer, $this->ownerRecord($candidates, $flagged, $viewer));
        }

        // Numéro enregistré par plusieurs comptes (anciennes données) : le premier enregistrement fait foi
        $owned = $candidates->sortBy('id')->first(fn (Declaration $d) => $d->type === DeclarationType::Mine && $d->status === DeclarationStatus::Owned);
        if ($owned) {
            $isViewersOwn = $viewer && $owned->user_id === $viewer->id;

            return new VerificationResult($isViewersOwn ? VerificationOutcome::Owner : VerificationOutcome::OwnedByOther, $category, $owned, $viewer);
        }

        return new VerificationResult(VerificationOutcome::Unknown, $category, viewer: $viewer);
    }

    /**
     * Objet déclaré trouvé alors qu'un autre compte l'a enregistré dans "C'est à moi" sans
     * le déclarer perdu : sa fiche. Rien si celui qui vérifie est ce propriétaire : lui doit
     * simplement voir que quelqu'un a trouvé son objet.
     *
     * @param Collection<int, Declaration> $candidates
     */
    private function ownerRecord(Collection $candidates, Declaration $flagged, ?User $viewer): ?Declaration
    {
        if ($flagged->type !== DeclarationType::Found) {
            return null;
        }

        $records = $candidates->filter(fn (Declaration $d) => $d->type === DeclarationType::Mine
            && $d->status === DeclarationStatus::Owned && $d->user_id !== $flagged->user_id);

        return $viewer && $records->contains('user_id', $viewer->id) ? null : $records->sortBy('id')->first();
    }
}
