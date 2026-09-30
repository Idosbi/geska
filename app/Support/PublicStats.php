<?php

namespace App\Support;

use App\Enums\DeclarationType;
use App\Enums\RestitutionStatus;
use App\Enums\Role;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Models\User;

/**
 * Chiffres clés affichés sur le site public (Accueil, À propos) : uniquement
 * des comptages réels, jamais de chiffres estimés.
 */
final class PublicStats
{
    /**
     * @return list<array{value: int, label: string}>
     */
    public static function all(): array
    {
        return [
            ['value' => Declaration::whereIn('type', [DeclarationType::Lost, DeclarationType::Found])->count(), 'label' => 'Objets déclarés'],
            ['value' => Restitution::where('status', RestitutionStatus::Completed)->count(), 'label' => 'Objets restitués'],
            ['value' => User::where('role', Role::Citizen)->count(), 'label' => 'Citoyens inscrits'],
            ['value' => count(config('geska.cities')), 'label' => 'Villes couvertes'],
        ];
    }
}
