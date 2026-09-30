<?php

namespace App\Services;

use App\Enums\Category;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Models\Declaration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Le propriétaire retrouve lui-même son objet, ou se ravise
 * (docs/regles-et-parcours.md, section 5) :
 * - "Retrouvé" : la perte quitte Objets perdus (reste dans l'Historique),
 *   la fiche C'est à moi liée redevient "À moi" ;
 * - "Remettre en recherche" (erreur) : l'inverse, sauf si une autre perte est
 *   déjà en cours pour ce numéro.
 */
final class LossRecovery
{
    /**
     * @return bool true s'il faut proposer d'enregistrer l'objet dans "C'est à moi"
     *              (pas de fiche, et jamais pour une pièce d'identité)
     */
    public function markFound(User $user, Declaration $loss): bool
    {
        $this->ensureOwnLoss($user, $loss, DeclarationStatus::Searching, "Cette perte ne peut plus être marquée retrouvée.");

        DB::transaction(function () use ($loss) {
            $loss->forceFill(['status' => DeclarationStatus::Found])->save();
            $loss->mineDeclaration?->forceFill(['status' => DeclarationStatus::Owned])->save();
        });

        return ! $loss->mineDeclaration && $loss->category !== Category::IdDocument;
    }

    public function reopen(User $user, Declaration $loss): void
    {
        $this->ensureOwnLoss($user, $loss, DeclarationStatus::Found, "Cette perte ne peut pas être remise en recherche.");

        $otherActiveLoss = $loss->identifier && $user->declarations()->activeLoss()
            ->whereKeyNot($loss->id)
            ->where('category', $loss->category)
            ->where('identifier', $loss->identifier)
            ->exists();
        if ($otherActiveLoss) {
            throw ValidationException::withMessages(['status' => 'Une autre déclaration de perte est déjà en cours pour cet objet.']);
        }

        DB::transaction(function () use ($loss) {
            $loss->forceFill(['status' => DeclarationStatus::Searching])->save();
            $loss->mineDeclaration?->forceFill(['status' => DeclarationStatus::Lost])->save();
        });
    }

    /** @throws ValidationException */
    private function ensureOwnLoss(User $user, Declaration $loss, DeclarationStatus $expected, string $message): void
    {
        if ($loss->user_id !== $user->id || $loss->type !== DeclarationType::Lost) {
            abort(403);
        }
        if ($loss->status !== $expected) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }
}
