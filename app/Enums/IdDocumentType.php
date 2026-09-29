<?php

namespace App\Enums;

/**
 * Type de pièce d'identité. Numéro : lettres et chiffres uniquement, entre
 * minLength() et MAX_LENGTH caractères (section 3).
 */
enum IdDocumentType: string
{
    case Cnib = 'cnib';
    case Passport = 'passport';
    case DrivingLicense = 'driving_license';
    case ProfessionalCard = 'professional_card';
    case Other = 'other';

    public const MAX_LENGTH = 15;

    public function label(): string
    {
        return match ($this) {
            self::Cnib => 'CNIB',
            self::Passport => 'Passeport',
            self::DrivingLicense => 'Permis de conduire',
            self::ProfessionalCard => 'Carte professionnelle',
            self::Other => 'Autre pièce',
        };
    }

    public function minLength(): int
    {
        return match ($this) {
            self::Cnib => 9,
            default => 4,
        };
    }
}
