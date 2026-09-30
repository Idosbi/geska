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
 * Partagés par « Parcourir » (public et autorité) et les listes de l'espace
 * autorité, qui peuvent en plus rechercher par numéro
 * (docs/regles-et-parcours.md, sections 9, 13 et 15).
 */
final class BrowseFilters
{
    /** « Parcourir » public : cartes */
    public const PER_PAGE = 15;

    /** Tableaux de l'autorité (listes et Parcourir) */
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
     * Déclarations visibles dans « Parcourir », filtrées. La recherche porte sur
     * le nom, le lieu et la description ; avec $searchIdentifiers, aussi sur le
     * numéro (jamais pour le public : il ne doit pas pouvoir le deviner).
     *
     * @param array<string, string|null> $filters
     * @return Builder<Declaration>
     */
    public static function query(array $filters, bool $searchIdentifiers = false): Builder
    {
        return self::apply(Declaration::query()->browsable(), $filters, $searchIdentifiers);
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
