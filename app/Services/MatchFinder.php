<?php

namespace App\Services;

use App\Enums\Category;
use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Models\Declaration;
use App\Notifications\MatchFound;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Rapprochement perte ↔ objet trouvé, DANS LES DEUX SENS
 * (docs/regles-et-parcours.md, section 6) :
 * - même catégorie, toujours ;
 * - pièce d'identité : même type de pièce ET numéro exact, jamais le titre ;
 * - téléphone / ordinateur : numéro exact si les deux en ont un, sinon le nom de l'objet ;
 * - une correspondance écartée ("Ce n'est pas mon objet") n'est plus proposée.
 */
final class MatchFinder
{
    /**
     * Cherche les correspondances d'une nouvelle déclaration et prévient le
     * propriétaire de la perte pour chacune.
     *
     * @return Collection<int, Declaration> déclarations correspondantes
     */
    public function findAndNotify(Declaration $declaration): Collection
    {
        $matches = $this->find($declaration);

        foreach ($matches as $match) {
            [$lost, $found] = $declaration->type === DeclarationType::Lost ? [$declaration, $match] : [$match, $declaration];
            $lost->recordEvent(DeclarationEventType::MatchFound, data: ['with' => $found->title]);
            $found->recordEvent(DeclarationEventType::MatchFound, data: ['with' => $lost->title]);
            $lost->user->notify(new MatchFound($lost, $found));
        }

        return $matches;
    }

    /**
     * @return Collection<int, Declaration>
     */
    public function find(Declaration $declaration): Collection
    {
        [$wantedType, $wantedStatus] = match ($declaration->type) {
            DeclarationType::Lost => [DeclarationType::Found, DeclarationStatus::Found],
            DeclarationType::Found => [DeclarationType::Lost, DeclarationStatus::Searching],
            default => [null, null],
        };
        if (! $wantedType) {
            return collect();
        }

        $query = Declaration::query()
            ->with('user')
            ->where('type', $wantedType)
            ->where('status', $wantedStatus)
            ->where('category', $declaration->category)
            ->where('user_id', '!=', $declaration->user_id) // jamais avec soi-même
            ->whereHas('user', fn (Builder $u) => $u->whereNull('suspended_at')) // ni avec un compte suspendu
            ->where(fn (Builder $q) => $this->matchingCriteria($q, $declaration));

        // Correspondances écartées par le propriétaire de la perte
        $query->whereNotExists(function ($q) use ($declaration) {
            $q->from('dismissed_matches');
            $declaration->type === DeclarationType::Lost
                ? $q->where('lost_declaration_id', $declaration->id)->whereColumn('found_declaration_id', 'declarations.id')
                : $q->where('found_declaration_id', $declaration->id)->whereColumn('lost_declaration_id', 'declarations.id');
        });

        return $query->latest()->get();
    }

    /** @param Builder<Declaration> $query */
    private function matchingCriteria(Builder $query, Declaration $declaration): void
    {
        if ($declaration->category === Category::IdDocument) {
            $query->where('id_document_type', $declaration->id_document_type)
                ->where('identifier', $declaration->identifier);

            return;
        }

        if ($declaration->identifier) {
            // Numéro exact, ou nom de l'objet quand l'autre déclaration n'a pas de numéro
            $query->where('identifier', $declaration->identifier)
                ->orWhere(fn (Builder $q) => $q->whereNull('identifier')->where(fn (Builder $t) => $this->similarTitle($t, $declaration->title)));
        } else {
            $this->similarTitle($query, $declaration->title);
        }
    }

    /**
     * Nom de l'objet proche : l'un contient l'autre, sans tenir compte de la casse.
     *
     * @param Builder<Declaration> $query
     */
    private function similarTitle(Builder $query, string $title): void
    {
        $title = mb_strtolower(trim($title));
        $query->whereRaw('LOWER(title) LIKE ?', ['%'.addcslashes($title, '%_\\').'%'])
            ->orWhereRaw('? LIKE CONCAT(\'%\', LOWER(title), \'%\')', [$title]);
    }
}
