<?php

namespace App\Enums;

/**
 * Catégorie d'objet. L'ordre des cas est l'ordre d'affichage partout dans
 * l'interface : Téléphone, Ordinateur, Pièce d'identité (section 3).
 */
enum Category: string
{
    case Phone = 'phone';
    case Computer = 'computer';
    case IdDocument = 'id_document';

    public function label(): string
    {
        return match ($this) {
            self::Phone => 'Téléphone',
            self::Computer => 'Ordinateur',
            self::IdDocument => "Pièce d'identité",
        };
    }

    /** Nom de l'icône Lucide */
    public function icon(): string
    {
        return match ($this) {
            self::Phone => 'smartphone',
            self::Computer => 'laptop',
            self::IdDocument => 'contact-2',
        };
    }

    /** Libellé de l'identifiant de l'objet */
    public function identifierLabel(): string
    {
        return match ($this) {
            self::Phone => 'IMEI',
            self::Computer => 'Adresse MAC',
            self::IdDocument => 'Numéro de la pièce',
        };
    }

    /** Exemple affiché dans le champ de saisie de l'identifiant */
    public function identifierPlaceholder(): string
    {
        return match ($this) {
            self::Phone => 'IMEI : XXXXXXXXXXXXXXX',
            self::Computer => 'Adresse MAC : XX:XX:XX:XX:XX:XX',
            self::IdDocument => 'Ex : B123456789',
        };
    }

    /** Une pièce d'identité ne peut jamais être déclarée "C'est à moi" */
    public function allowsType(DeclarationType $type): bool
    {
        return ! ($this === self::IdDocument && $type === DeclarationType::Mine);
    }

    /** Une pièce d'identité n'a ni nom d'objet, ni description, ni photo */
    public function hasObjectDetails(): bool
    {
        return $this !== self::IdDocument;
    }
}
