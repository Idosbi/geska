<?php

namespace App\Support;

use App\Enums\DeclarationType;
use App\Models\Declaration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Numéros enregistrés dans "C'est à moi" par plusieurs comptes : un objet n'a
 * qu'un propriétaire, donc l'un d'eux se trompe ou fraude
 * (docs/regles-et-parcours.md, section 14). Un nouvel enregistrement en double
 * est refusé à la déclaration ; ceci signale à l'admin ceux qui existent déjà.
 */
final class DuplicateIdentifiers
{
    public static function count(): int
    {
        return self::pairs()->get()->count();
    }

    /**
     * Fiches en double, groupées par numéro, la plus ancienne en premier.
     *
     * @return Collection<string, Collection<int, Declaration>>
     */
    public static function groups(): Collection
    {
        $pairs = self::pairs()->get();
        if ($pairs->isEmpty()) {
            return collect();
        }

        return Declaration::ofType(DeclarationType::Mine)
            ->with('user')
            ->where(function (Builder $q) use ($pairs) {
                foreach ($pairs as $pair) {
                    $q->orWhere(fn (Builder $w) => $w->where('category', $pair->category)->where('identifier', $pair->identifier));
                }
            })
            ->oldest()
            ->oldest('id')
            ->get()
            ->groupBy(fn (Declaration $d) => $d->category->value.'|'.$d->identifier);
    }

    /** @return Builder<Declaration> couples (catégorie, numéro) présents chez plusieurs comptes */
    private static function pairs(): Builder
    {
        return Declaration::ofType(DeclarationType::Mine)
            ->whereNotNull('identifier')
            ->select('category', 'identifier')
            ->groupBy('category', 'identifier')
            ->havingRaw('COUNT(DISTINCT user_id) > 1');
    }
}
