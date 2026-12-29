<?php

namespace App\Services;

use App\Enums\Category;
use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\IdDocumentType;
use App\Models\AdminAction;
use App\Models\Declaration;
use App\Models\User;
use App\Notifications\OfficialTheftReported;
use App\Notifications\RegisteredObjectFound;
use App\Support\Identifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Enregistre une déclaration validée (App\Http\Requests\StoreDeclarationRequest)
 * puis lance le rapprochement (docs/regles-et-parcours.md, sections 4 à 6).
 *
 * Tout ce qui ne vient pas du formulaire est déduit ici : auteur, statut
 * initial, signalement officiel, lien vers la fiche "C'est à moi".
 */
final class CreateDeclaration
{
    public function __construct(private readonly MatchFinder $matchFinder)
    {
    }

    /**
     * @param array<string, mixed> $data champs validés
     */
    public function handle(User $user, array $data, ?UploadedFile $photo = null, ?Declaration $fromMine = null, ?Declaration $fromLost = null): Declaration
    {
        $declaration = DB::transaction(function () use ($user, $data, $photo, $fromMine, $fromLost) {
            $type = DeclarationType::from($data['type']);
            $category = $fromMine?->category ?? Category::from($data['category']);
            $documentType = isset($data['id_document_type']) ? IdDocumentType::from($data['id_document_type']) : null;

            // Perte depuis une fiche : marque et modèle de la fiche font foi, comme le numéro
            $brand = $documentType ? null : ($fromMine?->brand ?? $data['brand']);
            $model = $documentType ? null : ($fromMine ? $fromMine->model : ($data['model'] ?? null));

            $declaration = new Declaration([
                'type' => $type,
                'category' => $category,
                'id_document_type' => $documentType,
                // Pièce d'identité : pas de nom d'objet, le titre est le type de pièce ;
                // sinon marque + modèle
                'title' => $documentType?->label() ?? ($fromMine?->title ?? Declaration::composeTitle($brand, $model)),
                'brand' => $brand,
                'model' => $model,
                'identifier' => $fromMine?->identifier ?? ($data['identifier'] ?? null),
                'description' => $data['description'] ?? null,
                'city' => $data['city'] ?? null,
                'location' => $data['location'] ?? null,
                'event_date' => $data['event_date'] ?? null,
            ]);
            $declaration->user()->associate($user);
            $declaration->status = $type->initialStatus();
            $declaration->is_official = $user->isAuthority();

            // Photo : celle envoyée, sinon (perte depuis une fiche) la photo de la fiche
            $declaration->photo_path = $photo?->store('declarations', 'public') ?? $fromMine?->photo_path;

            // Perte d'un objet enregistré dans "C'est à moi" : lien explicite vers
            // la fiche (bouton "Je l'ai perdu", ou simplement le même numéro)
            if ($type === DeclarationType::Lost) {
                $mine = $fromMine ?? $this->ownedRecord($user, $category, $declaration->identifier);
                $declaration->mineDeclaration()->associate($mine);
            }

            $declaration->save();

            // Objet retrouvé ou restitué enregistré dans "C'est à moi" : la perte
            // est rattachée à la fiche (elle quitte Objets perdus, historique commun)
            if ($type === DeclarationType::Mine && $fromLost) {
                $fromLost->mineDeclaration()->associate($declaration)->save();
                $declaration->recordEvent(DeclarationEventType::RegisteredAsMine, $user);
            } else {
                $declaration->recordEvent(DeclarationEventType::Declared, $user, $declaration->placeData());
            }

            // La fiche passe "Perdu" tant que la perte est en cours (section 5)
            if ($declaration->mineDeclaration) {
                $declaration->mineDeclaration->forceFill(['status' => DeclarationStatus::Lost])->save();
            }

            return $declaration;
        });

        $this->matchFinder->findAndNotify($declaration);
        $this->withdrawRecords($declaration);
        $this->alertRegisteredOwner($declaration);

        return $declaration;
    }

    /**
     * Signalement officiel « perdu / volé » d'une autorité sur un numéro qu'un autre
     * compte a enregistré dans "C'est à moi" (section 8) : sa fiche est retirée de
     * ses objets et il est invité à se présenter au service. GesKa ne juge pas à qui
     * l'appareil appartient ; la fiche part à la corbeille de l'admin, restaurable
     * si le service s'est trompé de numéro. Une fiche déjà déclarée perdue par son
     * propriétaire n'est pas touchée (c'est peut-être sa propre plainte).
     */
    private function withdrawRecords(Declaration $official): void
    {
        $authority = $official->user;
        if (! $authority->isAuthority() || $official->type !== DeclarationType::Lost || ! $official->identifier) {
            return;
        }

        Declaration::ofType(DeclarationType::Mine)
            ->with('user')
            ->where('category', $official->category)
            ->where('identifier', $official->identifier)
            ->where('status', DeclarationStatus::Owned)
            ->where('user_id', '!=', $authority->id)
            ->get()
            ->each(function (Declaration $record) use ($official, $authority) {
                $record->forceFill(['deletion_reason' => "Déclaré volé par {$authority->name} (signalement officiel n° {$official->id})"])->save();
                $record->delete(); // corbeille : photo de preuve conservée tant qu'elle est restaurable

                AdminAction::record('declaration.official_theft', "« {$record->title} » (n° {$record->id}) de {$record->user->name}", "Déclaré volé par {$authority->name} — signalement n° {$official->id}");
                $record->user->notify(new OfficialTheftReported($record, $authority));
            });
    }

    /**
     * Objet déclaré trouvé alors qu'un autre compte l'a enregistré dans "C'est à moi" sans
     * le déclarer perdu (section 8) : son propriétaire est prévenu. S'il l'a déjà déclaré
     * perdu, c'est le rapprochement qui l'a prévenu ; un compte suspendu ne l'est jamais.
     */
    private function alertRegisteredOwner(Declaration $found): void
    {
        if ($found->type !== DeclarationType::Found || ! $found->identifier) {
            return;
        }

        $record = Declaration::recordOfAnother($found->category, $found->identifier, $found->user);
        if ($record?->status === DeclarationStatus::Owned && ! $record->user->isSuspended()) {
            $record->user->notify(new RegisteredObjectFound($record, $found));
        }
    }

    private function ownedRecord(User $user, Category $category, ?string $identifier): ?Declaration
    {
        if (! $identifier) {
            return null;
        }

        return $user->declarations()
            ->ofType(DeclarationType::Mine)
            ->where('status', DeclarationStatus::Owned)
            ->where('category', $category)
            ->where('identifier', Identifier::normalize($category, $identifier))
            ->first();
    }
}
