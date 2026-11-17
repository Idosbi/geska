<?php

namespace App\Support;

use App\Enums\Category;
use App\Enums\DeclarationType;
use App\Models\Declaration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Validation\Rule;

/**
 * Filtres des listes d'objets : type, catégorie, ville, recherche, tri par date.
 * Utilisés par les listes de l'espace autorité (dont « Tous mes signalements »),
 * qui peuvent en plus rechercher par numéro (docs/regles-et-parcours.md, section 15).
 */
final class BrowseFilters
{
    /** Tableaux de l'autorité */
    public const PER_PAGE_TABLE = 25;

    public const SORTS = ['recent' => 'Plus récents', 'ancien' => 'Plus anciens'];

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'type' => ['nullable', Rule::in([DeclarationType::Lost->value, DeclarationType::Found->value])],
            'category' => ['nullable', Rule::enum(Category::class)],
            'city' => ['nullable', Rule::in(config('geska.cities'))],
            'q' => ['nullable', 'string', 'max:100'],
            'tri' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ];
    }


    /**
     * Applique les filtres et le tri à une requête de déclarations (requête
     * libre ou relation, ex. les déclarations d'un utilisateur).
     *
     * @template T of Builder<Declaration>|Relation
     *
     * @param T $query
     * @param array<string, string|null> $filters
     * @return T
     */
    public static function apply(Builder|Relation $query, array $filters, bool $searchIdentifiers = false): Builder|Relation
    {
        return $query
            ->when($filters['type'] ?? null, fn ($q, string $type) => $q->where('type', $type))
            ->when($filters['category'] ?? null, fn ($q, string $category) => $q->where('category', $category))
            ->when($filters['city'] ?? null, fn ($q, string $city) => $q->where('city', $city))
            ->when($filters['q'] ?? null, function ($q, string $search) use ($searchIdentifiers) {
                $like = '%'.addcslashes(trim($search), '%_\\').'%';
                // Numéros stockés normalisés : majuscules, sans espaces ni tirets
                $identifier = '%'.addcslashes(strtoupper(preg_replace('/[\s-]+/', '', $search)), '%_\\').'%';

                $q->where(fn (Builder $w) => $w->where('title', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->when($searchIdentifiers, fn (Builder $i) => $i->orWhere('identifier', 'like', $identifier)));
            })
            ->when(($filters['tri'] ?? null) === 'ancien', fn ($q) => $q->oldest(), fn ($q) => $q->latest());
    }
}
