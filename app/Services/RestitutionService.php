<?php

namespace App\Services;

use App\Enums\Category;
use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\RestitutionStatus;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Models\User;
use App\Notifications\RestitutionCompleted;
use App\Notifications\RestitutionStarted;
use App\Support\Space;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Correspondances et restitution à double validation
 * (docs/regles-et-parcours.md, sections 6 et 7) :
 * - le propriétaire d'une perte écarte une correspondance, ou lance la restitution ;
 * - chaque partie confirme indépendamment la remise en main propre ;
 * - la restitution n'est terminée que lorsque les deux ont confirmé.
 * Toutes les écritures se font dans une transaction.
 */
final class RestitutionService
{
    public function __construct(
        private readonly MatchFinder $matchFinder,
        private readonly LossRecovery $lossRecovery,
    ) {
    }

    /** "Ce n'est pas mon objet" : la correspondance ne sera plus proposée */
    public function dismiss(User $user, Declaration $lost, Declaration $found): void
    {
        $this->ensureValidMatch($user, $lost, $found);

        $lost->dismissedMatches()->syncWithoutDetaching([$found->id]);
    }

    /** "C'est mon objet" : lance la restitution, les deux déclarations passent "en cours" */
    public function initiate(User $user, Declaration $lost, Declaration $found): Restitution
    {
        $restitution = DB::transaction(function () use ($user, $lost, $found) {
            // Relus verrouillés : deux clics simultanés ne créent pas deux restitutions
            $lost = Declaration::lockForUpdate()->findOrFail($lost->id);
            $found = Declaration::lockForUpdate()->findOrFail($found->id);
            $this->ensureValidMatch($user, $lost, $found);

            $restitution = new Restitution;
            $restitution->forceFill([
                'lost_declaration_id' => $lost->id,
                'found_declaration_id' => $found->id,
                'initiated_by' => $user->id,
                'status' => RestitutionStatus::Pending,
            ])->save();

            $lost->forceFill(['status' => DeclarationStatus::InProgress])->save();
            $found->forceFill(['status' => DeclarationStatus::InProgress])->save();
            $lost->recordEvent(DeclarationEventType::RestitutionStarted, $user);
            $found->recordEvent(DeclarationEventType::RestitutionStarted, $user);

            return $restitution;
        });

        $found->user->notify(new RestitutionStarted($restitution));

        return $restitution;
    }

    /**
     * Confirmation de la remise par l'une des parties (déduite du compte connecté).
     * Terminée quand les deux ont confirmé : déclarations "restituées", fiche
     * C'est à moi du propriétaire réactivée, les deux parties prévenues.
     */
    public function confirm(User $user, Restitution $restitution): Restitution
    {
        $completedNow = false;

        $restitution = DB::transaction(function () use ($user, $restitution, &$completedNow) {
            $restitution = Restitution::lockForUpdate()->findOrFail($restitution->id);
            $lost = $restitution->lostDeclaration;
            $found = $restitution->foundDeclaration;

            $column = match ($user->id) {
                $lost->user_id => 'lost_confirmed_at',
                $found->user_id => 'found_confirmed_at',
                default => throw ValidationException::withMessages(['restitution' => 'Vous ne faites pas partie de cette restitution.']),
            };

            if ($restitution->isCompleted() || $restitution->{$column}) {
                return $restitution; // déjà confirmé : rien à faire
            }

            $restitution->forceFill([$column => now()]);
            ($column === 'lost_confirmed_at' ? $lost : $found)->recordEvent(DeclarationEventType::RestitutionConfirmed, $user);

            if ($restitution->lost_confirmed_at && $restitution->found_confirmed_at) {
                $restitution->status = RestitutionStatus::Completed;
                $lost->forceFill(['status' => DeclarationStatus::Returned])->save();
                $found->forceFill(['status' => DeclarationStatus::Returned])->save();
                $lost->recordEvent(DeclarationEventType::RestitutionCompleted);
                $found->recordEvent(DeclarationEventType::RestitutionCompleted);

                // L'objet revient dans C'est à moi : fiche réactivée, ou créée si
                // la perte a déjà une photo et un numéro (jamais pour une pièce)
                if ($lost->mineDeclaration) {
                    $lost->mineDeclaration->forceFill(['status' => DeclarationStatus::Owned])->save();
                } elseif ($lost->user->isCitizen() && $lost->category !== Category::IdDocument && $lost->identifier && $lost->photo_path) {
                    $record = $this->lossRecovery->createRecordFromLoss($lost, $lost->identifier);
                    $record->recordEvent(DeclarationEventType::RegisteredAsMine, $lost->user);
                }
                $completedNow = true;
            }

            $restitution->save();

            return $restitution;
        });

        if ($completedNow) {
            $lost = $restitution->lostDeclaration->fresh();
            // Propriétaire : sa fiche C'est à moi ; sinon, lien vers le formulaire
            // pré-rempli pour l'y enregistrer (photo ou numéro à compléter)
            $lostLink = match (true) {
                (bool) $lost->mine_declaration_id => Space::route('mine', [], false, $lost->user),
                // Pièce d'identité, ou perte d'une autorité : jamais de fiche C'est à moi
                $lost->category === Category::IdDocument || ! $lost->user->isCitizen() => Space::route('declarations.show', $lost, false, $lost->user),
                default => Space::route('declare', ['type' => 'mine', 'from_lost' => $lost->id], false, $lost->user),
            };
            $lost->user->notify(new RestitutionCompleted($lost->title, $lostLink));
            $restitution->foundDeclaration->user->notify(new RestitutionCompleted($restitution->foundDeclaration->title, Space::route('returned', [], false, $restitution->foundDeclaration->user)));
        }

        return $restitution;
    }

    /**
     * La perte est bien au citoyen et encore recherchée, l'objet trouvé encore
     * disponible, et c'est une correspondance valide (même catégorie, numéro...).
     *
     * @throws ValidationException
     */
    private function ensureValidMatch(User $user, Declaration $lost, Declaration $found): void
    {
        $error = match (true) {
            $lost->user_id !== $user->id || $lost->type !== DeclarationType::Lost => 'Cette déclaration de perte ne vous appartient pas.',
            $lost->status !== DeclarationStatus::Searching => "Cette déclaration n'est plus en recherche.",
            $found->type !== DeclarationType::Found || $found->status !== DeclarationStatus::Found => "Cet objet n'est plus disponible pour une restitution.",
            ! $this->matchFinder->find($lost)->contains('id', $found->id) => "Cet objet ne correspond pas à votre déclaration.",
            default => null,
        };

        if ($error) {
            throw ValidationException::withMessages(['restitution' => $error]);
        }
    }
}
