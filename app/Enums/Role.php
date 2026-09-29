<?php

namespace App\Enums;

/**
 * Rôle d'un compte. Un compte autorité n'est jamais créé par inscription
 * libre, uniquement par l'admin (docs/regles-et-parcours.md, section 2).
 */
enum Role: string
{
    case Citizen = 'citizen';
    case Authority = 'authority';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Citizen => 'Citoyen',
            self::Authority => 'Autorité',
            self::Admin => 'Administrateur',
        };
    }
}
