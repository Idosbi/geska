<?php

namespace App\Support;

/**
 * Numéro de téléphone sous une forme unique (+226XXXXXXXX), pour que
 * "70 00 00 01", "0022670000001" et "+226 70-00-00-01" désignent le même
 * compte à l'inscription comme à la connexion.
 */
final class Phone
{
    public const COUNTRY_CODE = '+226';

    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/[\s.\-()]+/', '', trim($value));
        if ($value === '') {
            return null;
        }

        if (str_starts_with($value, '00')) {
            $value = '+'.substr($value, 2);
        }

        // Numéro local burkinabè (8 chiffres) : on ajoute l'indicatif
        if (preg_match('/^\d{8}$/', $value)) {
            $value = self::COUNTRY_CODE.$value;
        }

        return $value;
    }
}
