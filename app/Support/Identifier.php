<?php

namespace App\Support;

use App\Enums\Category;
use App\Enums\IdDocumentType;

/**
 * Identifiant d'un objet (IMEI, adresse MAC, numéro de pièce) : une seule
 * forme normalisée est stockée, pour que la vérification et le rapprochement
 * se fassent toujours sur le numéro exact (docs/regles-et-parcours.md, sections 3 et 8).
 */
final class Identifier
{
    /**
     * Forme normalisée, utilisée partout (stockage, comparaison) :
     * - IMEI            : chiffres seuls (espaces et tirets retirés)
     * - Adresse MAC     : majuscules, séparateur ":" (AA-BB-... devient AA:BB:...)
     * - Pièce d'identité : majuscules, sans espaces ni tirets
     */
    public static function normalize(Category $category, string $value): string
    {
        $value = trim($value);

        return match ($category) {
            Category::Phone => preg_replace('/[\s-]+/', '', $value),
            Category::Computer => strtoupper(str_replace('-', ':', preg_replace('/\s+/', '', $value))),
            Category::IdDocument => strtoupper(preg_replace('/[\s-]+/', '', $value)),
        };
    }

    /**
     * Message d'erreur si la valeur (normalisée ou non) est invalide, sinon null.
     * Pour une pièce d'identité, le type précise la longueur minimale ; sans
     * type (formulaire de vérification), seule la règle générale s'applique.
     */
    public static function error(Category $category, string $value, ?IdDocumentType $documentType = null): ?string
    {
        $value = self::normalize($category, $value);

        return match ($category) {
            Category::Phone => preg_match('/^\d{14,16}$/', $value)
                ? null
                : "L'IMEI ne doit contenir que des chiffres, sans lettre (15 chiffres en général).",
            Category::Computer => preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $value)
                ? null
                : "L'adresse MAC doit suivre le format AA:BB:CC:DD:EE:FF (paires de chiffres ou lettres A à F).",
            Category::IdDocument => self::documentNumberError($value, $documentType),
        };
    }

    private static function documentNumberError(string $value, ?IdDocumentType $documentType): ?string
    {
        if (! preg_match('/^[A-Z0-9]+$/', $value)) {
            return 'Le numéro de la pièce ne doit contenir que des lettres et des chiffres.';
        }

        $min = $documentType?->minLength() ?? 4;
        $length = strlen($value);
        if ($length < $min || $length > IdDocumentType::MAX_LENGTH) {
            $name = $documentType ? 'de '.$documentType->label() : 'de la pièce';

            return "Le numéro {$name} doit contenir entre {$min} et ".IdDocumentType::MAX_LENGTH.' caractères.';
        }

        return null;
    }
}
