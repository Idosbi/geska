<?php

namespace App\Support;

use App\Enums\Category;
use App\Enums\DeclarationType;
use App\Models\Declaration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/**
 * Filtres de « Parcourir » : type, catégorie, ville, recherche. Partagés par
 * la page publique et le Parcourir intégré de l'autorité, qui peut en plus
 * rechercher par numéro (docs/regles-et-parcours.md, sections 9, 13 et 15).
 */
final class BrowseFilters
{
    public const PER_PAGE = 15;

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
        return Declaration::query()
            ->browsable()
            ->when($filters['type'] ?? null, fn (Builder $q, string $type) => $q->where('type', $type))
            ->when($filters['category'] ?? null, fn (Builder $q, string $category) => $q->where('category', $category))
            ->when($filters['city'] ?? null, fn (Builder $q, string $city) => $q->where('city', $city))
            ->when($filters['q'] ?? null, function (Builder $q, string $search) use ($searchIdentifiers) {
                $like = '%'.addcslashes(trim($search), '%_\\').'%';
                // Numéros stockés normalisés : majuscules, sans espaces ni tirets
                $identifier = '%'.addcslashes(strtoupper(preg_replace('/[\s-]+/', '', $search)), '%_\\').'%';

                $q->where(fn (Builder $w) => $w->where('title', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->when($searchIdentifiers, fn (Builder $i) => $i->orWhere('identifier', 'like', $identifier)));
            })
            ->latest();
    }
}
