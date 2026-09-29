<?php

use App\Enums\Category;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\IdDocumentType;

/*
| Règles portées par les Enums : docs/regles-et-parcours.md, sections 3 et 4.
*/

test("les catégories sont dans l'ordre d'affichage", function () {
    expect(array_map(fn (Category $c) => $c->label(), Category::cases()))
        ->toBe(['Téléphone', 'Ordinateur', "Pièce d'identité"]);
});

test("une pièce d'identité ne peut jamais être déclarée C'est à moi", function () {
    expect(Category::IdDocument->allowsType(DeclarationType::Mine))->toBeFalse()
        ->and(Category::IdDocument->allowsType(DeclarationType::Lost))->toBeTrue()
        ->and(Category::IdDocument->allowsType(DeclarationType::Found))->toBeTrue()
        ->and(Category::Phone->allowsType(DeclarationType::Mine))->toBeTrue();
});

test("une pièce d'identité n'a ni nom d'objet, ni description, ni photo", function () {
    expect(Category::IdDocument->hasObjectDetails())->toBeFalse()
        ->and(Category::Phone->hasObjectDetails())->toBeTrue();
});

test('longueur minimale des numéros de pièce', function () {
    expect(IdDocumentType::Cnib->minLength())->toBe(9)
        ->and(IdDocumentType::Passport->minLength())->toBe(4)
        ->and(IdDocumentType::MAX_LENGTH)->toBe(15);
});

test('statut initial selon le type', function () {
    expect(DeclarationType::Lost->initialStatus())->toBe(DeclarationStatus::Searching)
        ->and(DeclarationType::Found->initialStatus())->toBe(DeclarationStatus::Found)
        ->and(DeclarationType::Mine->initialStatus())->toBe(DeclarationStatus::Owned);
});

test('une fiche C\'est à moi ne peut être que "à moi" ou "perdu"', function () {
    expect(DeclarationType::Mine->allowedStatuses())->toBe([DeclarationStatus::Owned, DeclarationStatus::Lost])
        ->and(in_array(DeclarationStatus::Searching, DeclarationType::Mine->allowedStatuses(), true))->toBeFalse();
});

test('libellés des badges selon le type', function () {
    expect(DeclarationStatus::Found->label(DeclarationType::Lost))->toBe('Retrouvé')
        ->and(DeclarationStatus::Found->label(DeclarationType::Found))->toBe('Trouvé')
        ->and(DeclarationStatus::Lost->label(DeclarationType::Mine))->toBe('Perdu');
});

test('plus rien ne se modifie pendant ou après une restitution', function () {
    expect(DeclarationStatus::InProgress->isLocked())->toBeTrue()
        ->and(DeclarationStatus::Returned->isLocked())->toBeTrue()
        ->and(DeclarationStatus::Searching->isLocked())->toBeFalse();
});
