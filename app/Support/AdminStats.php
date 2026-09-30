<?php

namespace App\Support;

use App\Enums\Category;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\RestitutionStatus;
use App\Enums\Role;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Statistiques de la vue d'ensemble de l'admin (docs/regles-et-parcours.md,
 * section 14) : chiffres clés, évolution sur 30 jours, répartition par ville et
 * par catégorie. Uniquement des comptages réels.
 */
final class AdminStats
{
    public const DAYS = 30;

    /**
     * @return array<string, int|float|null>
     */
    public static function totals(): array
    {
        $since = now()->subDays(self::DAYS);
        $lost = Declaration::where('type', DeclarationType::Lost);
        $lostTotal = (clone $lost)->count();
        $lostResolved = (clone $lost)->whereIn('status', [DeclarationStatus::Found, DeclarationStatus::Returned])->count();

        return [
            'lost' => $lostTotal,
            'lost_searching' => (clone $lost)->where('status', DeclarationStatus::Searching)->count(),
            'found' => Declaration::where('type', DeclarationType::Found)->count(),
            'found_available' => Declaration::where('type', DeclarationType::Found)->where('status', DeclarationStatus::Found)->count(),
            'mine' => Declaration::where('type', DeclarationType::Mine)->count(),
            'declarations_recent' => Declaration::whereIn('type', [DeclarationType::Lost, DeclarationType::Found])->where('created_at', '>=', $since)->count(),
            'restitutions' => Restitution::where('status', RestitutionStatus::Completed)->count(),
            'restitutions_pending' => Restitution::where('status', RestitutionStatus::Pending)->count(),
            'restitutions_recent' => Restitution::where('status', RestitutionStatus::Completed)->where('updated_at', '>=', $since)->count(),
            // Pertes retrouvées ou restituées / pertes déclarées (null tant qu'il n'y en a aucune)
            'resolution_rate' => $lostTotal ? round($lostResolved / $lostTotal * 100) : null,
            'citizens' => User::where('role', Role::Citizen)->count(),
            'citizens_recent' => User::where('role', Role::Citizen)->where('created_at', '>=', $since)->count(),
            'authorities' => User::where('role', Role::Authority)->count(),
        ];
    }

    /**
     * Séries quotidiennes des 30 derniers jours (jours sans activité à 0).
     *
     * @return array<string, array{title: string, points: list<array{date: Carbon, value: int}>}>
     */
    public static function daily(): array
    {
        return [
            'declarations' => [
                'title' => 'Nouvelles déclarations',
                'points' => self::perDay(Declaration::whereIn('type', [DeclarationType::Lost, DeclarationType::Found]), 'created_at'),
            ],
            'restitutions' => [
                'title' => 'Restitutions terminées',
                'points' => self::perDay(Restitution::where('status', RestitutionStatus::Completed), 'updated_at'),
            ],
            'citizens' => [
                'title' => 'Nouveaux citoyens',
                'points' => self::perDay(User::where('role', Role::Citizen), 'created_at'),
            ],
        ];
    }

    /**
     * Déclarations perdues et trouvées par ville, de la plus active à la moins active.
     *
     * @return list<array{label: string, value: int}>
     */
    public static function byCity(): array
    {
        return Declaration::whereIn('type', [DeclarationType::Lost, DeclarationType::Found])
            ->whereNotNull('city')
            ->selectRaw('city, COUNT(*) as total')
            ->groupBy('city')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['label' => $row->city, 'value' => (int) $row->total])
            ->all();
    }

    /**
     * Déclarations perdues et trouvées par catégorie, dans l'ordre des catégories.
     *
     * @return list<array{label: string, value: int}>
     */
    public static function byCategory(): array
    {
        $counts = Declaration::whereIn('type', [DeclarationType::Lost, DeclarationType::Found])
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return array_map(fn (Category $c) => ['label' => $c->label(), 'value' => (int) ($counts[$c->value] ?? 0)], Category::cases());
    }

    /**
     * @param Builder<\Illuminate\Database\Eloquent\Model> $query
     * @return list<array{date: Carbon, value: int}>
     */
    private static function perDay(Builder $query, string $column): array
    {
        $start = now()->subDays(self::DAYS - 1)->startOfDay();
        $counts = $query->where($column, '>=', $start)
            ->selectRaw("DATE({$column}) as day, COUNT(*) as total")
            ->groupBy('day')
            ->pluck('total', 'day');

        $points = [];
        foreach (CarbonPeriod::create($start, now()->startOfDay()) as $day) {
            $points[] = ['date' => $day->copy(), 'value' => (int) ($counts[$day->toDateString()] ?? 0)];
        }

        return $points;
    }
}
