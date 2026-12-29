<?php

namespace App\Services;

use App\Enums\Category;
use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Models\Declaration;
use App\Models\User;
use App\Support\Identifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Le propriétaire retrouve lui-même son objet, ou le perd à nouveau
 * (docs/regles-et-parcours.md, section 5). Chaque changement est inscrit
 * dans l'historique de l'objet.
 *
 * - "Je l'ai retrouvé" (sur une perte) : l'objet revient dans C'est à moi —
 *   sa fiche est réactivée, ou créée (photo et numéro demandés s'ils manquent).
 *   Jamais de fiche pour une pièce d'identité. Si un objet trouvé porte le même
 *   numéro, le retour passe par RestitutionService::recover() : l'objet trouvé
 *   est clos en même temps.
 * - "Je l'ai perdu" (sur une fiche C'est à moi) : avec la date et le lieu. Si la
 *   dernière perte avait été marquée retrouvée (erreur), elle est rouverte ;
 *   sinon une nouvelle perte est créée. Le rapprochement est relancé.
 */
final class LossRecovery
{
    public function __construct(private readonly MatchFinder $matchFinder)
    {
    }

    /**
     * @return Declaration|null la fiche C'est à moi de l'objet (null pour une pièce d'identité)
     *
     * @throws ValidationException photo ou numéro manquants pour créer la fiche
     */
    public function markFound(User $user, Declaration $loss, ?UploadedFile $photo = null, ?string $identifier = null): ?Declaration
    {
        $this->ensureOwn($user, $loss, DeclarationType::Lost);
        if ($loss->status !== DeclarationStatus::Searching) {
            throw ValidationException::withMessages(['status' => 'Cette perte ne peut plus être marquée retrouvée.']);
        }

        // Un objet trouvé porte le même numéro : c'est forcément lui. Le retour passe
        // par RestitutionService::recover(), qui clôt aussi l'objet trouvé (sinon il
        // resterait affiché comme disponible)
        $sameNumber = $loss->identifier
            ? $this->matchFinder->find($loss)->firstWhere('identifier', $loss->identifier)
            : null;
        if ($sameNumber) {
            throw ValidationException::withMessages(['status' => "Un objet trouvé porte le même numéro : c'est le vôtre. Confirmez que vous l'avez récupéré auprès de la personne qui l'a trouvé."]);
        }

        $record = $loss->mineDeclaration;
        // Pas de fiche sur un numéro qu'un autre compte a déjà enregistré : la perte est
        // close, mais l'objet ne devient pas "à moi" (un objet n'a qu'un propriétaire)
        $needsNewRecord = ! $record && $loss->category !== Category::IdDocument && $user->isCitizen()
            && ! ($loss->identifier && Declaration::registeredByAnother($loss->category, $loss->identifier, $user));

        // Fiche à créer : il faut un numéro et une photo de preuve (règles de C'est à moi)
        if ($needsNewRecord) {
            $identifier = $loss->identifier ?? ($identifier ? Identifier::normalize($loss->category, $identifier) : null);
            $errors = [];
            if (! $identifier) {
                $errors['identifier'] = "Indiquez le numéro de l'objet pour l'enregistrer dans C'est à moi.";
            } elseif (! $loss->identifier && ($error = Identifier::error($loss->category, $identifier))) {
                $errors['identifier'] = $error;
            } elseif (! $loss->identifier && Declaration::registeredByAnother($loss->category, $identifier, $user)) {
                $errors['identifier'] = "Ce numéro est déjà enregistré dans C'est à moi par un autre compte. Contactez l'équipe GesKa si l'objet est bien à vous.";
            }
            if (! $photo && ! $loss->photo_path) {
                $errors['photo'] = "Ajoutez une photo de preuve de possession pour l'enregistrer dans C'est à moi.";
            }
            if ($errors) {
                throw ValidationException::withMessages($errors)->errorBag('markFound'.$loss->id);
            }
        }

        return DB::transaction(function () use ($user, $loss, $record, $needsNewRecord, $photo, $identifier) {
            $loss->forceFill(['status' => DeclarationStatus::Found])->save();
            $loss->recordEvent(DeclarationEventType::MarkedFound, $user);

            if ($record) {
                $record->forceFill(['status' => DeclarationStatus::Owned])->save();
            } elseif ($needsNewRecord) {
                $record = $this->createRecordFromLoss($loss, $identifier, $photo?->store('declarations', 'public'));
                $record->recordEvent(DeclarationEventType::RegisteredAsMine, $user);
            }

            return $record;
        });
    }

    /**
     * Fiche C'est à moi créée à partir d'une perte retrouvée ou restituée
     * (aussi utilisé par RestitutionService quand la perte a tout ce qu'il faut).
     */
    public function createRecordFromLoss(Declaration $loss, string $identifier, ?string $photoPath = null): Declaration
    {
        $record = new Declaration([
            'type' => DeclarationType::Mine,
            'category' => $loss->category,
            'title' => $loss->title,
            'brand' => $loss->brand,
            'model' => $loss->model,
            'identifier' => $identifier,
            'description' => $loss->description,
        ]);
        $record->user()->associate($loss->user);
        $record->status = DeclarationStatus::Owned;
        $record->photo_path = $photoPath ?? $loss->photo_path;
        $record->save();

        $loss->mineDeclaration()->associate($record)->save();

        return $record;
    }

    /**
     * "Je l'ai perdu" sur une fiche C'est à moi.
     *
     * @param array{event_date: string, city: string, location: string} $place
     */
    public function loseAgain(User $user, Declaration $record, array $place): Declaration
    {
        $this->ensureOwn($user, $record, DeclarationType::Mine);
        if ($record->status !== DeclarationStatus::Owned) {
            throw ValidationException::withMessages(['status' => 'Cet objet est déjà déclaré perdu.']);
        }

        $loss = DB::transaction(function () use ($user, $record, $place) {
            // Seulement ses propres pertes : après une cession, celles de l'ancien propriétaire restent les siennes
            $lastLoss = $record->lossDeclarations()->where('user_id', $user->id)->latest('id')->first();

            if ($lastLoss && $lastLoss->status === DeclarationStatus::Found) {
                // Marquée retrouvée par erreur (ou reperdue) : on rouvre la même perte
                $lastLoss->fill($place)->forceFill(['status' => DeclarationStatus::Searching])->save();
                $lastLoss->recordEvent(DeclarationEventType::LostAgain, $user, $lastLoss->placeData());
                $loss = $lastLoss;
            } else {
                $loss = new Declaration([
                    'type' => DeclarationType::Lost,
                    'category' => $record->category,
                    'title' => $record->title,
                    'brand' => $record->brand,
                    'model' => $record->model,
                    'identifier' => $record->identifier,
                    'description' => $record->description,
                    ...$place,
                ]);
                $loss->user()->associate($user);
                $loss->mineDeclaration()->associate($record);
                $loss->status = DeclarationStatus::Searching;
                $loss->photo_path = $record->photo_path;
                $loss->save();
                $loss->recordEvent(DeclarationEventType::Declared, $user, $loss->placeData());
            }

            $record->forceFill(['status' => DeclarationStatus::Lost])->save();

            return $loss;
        });

        $this->matchFinder->findAndNotify($loss);

        return $loss;
    }

    /** La déclaration d'un autre compte répond « introuvable » : on ne confirme pas qu'elle existe */
    private function ensureOwn(User $user, Declaration $declaration, DeclarationType $type): void
    {
        if ($declaration->user_id !== $user->id || $declaration->type !== $type) {
            abort(404);
        }
    }
}
