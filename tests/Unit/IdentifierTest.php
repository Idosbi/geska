<?php

use App\Enums\Category;
use App\Enums\IdDocumentType;
use App\Support\Identifier;

/*
| Règles des identifiants : docs/regles-et-parcours.md, section 3.
*/

describe('normalisation', function () {
    test('un IMEI garde seulement ses chiffres', function () {
        expect(Identifier::normalize(Category::Phone, ' 35 693803-5643809 '))->toBe('356938035643809');
    });

    test("une adresse MAC passe en majuscules avec le séparateur ':'", function () {
        expect(Identifier::normalize(Category::Computer, 'aa-bb-cc-dd-ee-ff'))->toBe('AA:BB:CC:DD:EE:FF');
    });

    test("un numéro de pièce passe en majuscules, sans espaces ni tirets", function () {
        expect(Identifier::normalize(Category::IdDocument, 'b123 456-789'))->toBe('B123456789');
    });
});

describe('IMEI', function () {
    test('valide : 14 à 16 chiffres', function (string $imei) {
        expect(Identifier::error(Category::Phone, $imei))->toBeNull();
    })->with(['35693803564380', '356938035643809', '3569380356438091']);

    test('invalide : lettres ou mauvaise longueur', function (string $imei) {
        expect(Identifier::error(Category::Phone, $imei))->not->toBeNull();
    })->with(['35693803564380A', '1234567890123', '35693803564380912']);
});

describe('adresse MAC', function () {
    test('valide avec ":" ou "-"', function (string $mac) {
        expect(Identifier::error(Category::Computer, $mac))->toBeNull();
    })->with(['AA:BB:CC:DD:EE:FF', 'aa-bb-cc-dd-ee-ff', '00:1A:2b:3C:4d:5E']);

    test('invalide', function (string $mac) {
        expect(Identifier::error(Category::Computer, $mac))->not->toBeNull();
    })->with(['AABBCCDDEEFF', 'GG:BB:CC:DD:EE:FF', 'AA:BB:CC:DD:EE']);
});

describe("pièce d'identité", function () {
    test('CNIB : 9 à 15 caractères', function (string $number, bool $valid) {
        expect(Identifier::error(Category::IdDocument, $number, IdDocumentType::Cnib) === null)->toBe($valid);
    })->with([
        ['B1234567', false],          // 8
        ['B12345678', true],          // 9
        ['B123456789', true],         // 10
        ['B12345678901234', true],    // 15
        ['B123456789012345', false],  // 16
    ]);

    test('autres pièces : 4 à 15 caractères', function (string $number, bool $valid) {
        expect(Identifier::error(Category::IdDocument, $number, IdDocumentType::Passport) === null)->toBe($valid);
    })->with([
        ['A12', false],
        ['A123', true],
        ['A12345678901234', true],
        ['A123456789012345', false],
    ]);

    test('lettres et chiffres uniquement', function () {
        expect(Identifier::error(Category::IdDocument, 'AB#1234', IdDocumentType::Passport))
            ->toBe('Le numéro de la pièce ne doit contenir que des lettres et des chiffres.');
    });

    test("le message d'erreur nomme le type de pièce", function () {
        expect(Identifier::error(Category::IdDocument, 'B1234567', IdDocumentType::Cnib))
            ->toBe('Le numéro de CNIB doit contenir entre 9 et 15 caractères.');
    });

    test('sans type (vérification), la règle générale 4 à 15 s\'applique', function () {
        expect(Identifier::error(Category::IdDocument, 'B1234'))->toBeNull()
            ->and(Identifier::error(Category::IdDocument, 'B12'))->not->toBeNull();
    });
});
