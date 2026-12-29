<?php

use App\Enums\Category;
use App\Enums\DeclarationStatus;
use App\Enums\IdDocumentType;
use App\Models\Declaration;
use App\Models\User;
use App\Services\IdentifierVerification;
use App\Services\VerificationOutcome;

/*
| Vérification d'un numéro : docs/regles-et-parcours.md, section 8.
*/

beforeEach(function () {
    $this->verification = app(IdentifierVerification::class);
});

function withStatus(Declaration $declaration, DeclarationStatus $status): Declaration
{
    $declaration->forceFill(['status' => $status])->save();

    return $declaration;
}

test('aucune déclaration : objet inconnu', function () {
    $result = $this->verification->verify(Category::Phone, '356938035643809');

    expect($result->outcome)->toBe(VerificationOutcome::Unknown)
        ->and($result->title())->toBe('Objet inconnu')
        ->and($result->color())->toBe('gray');
});

test('un téléphone déclaré perdu est signalé', function () {
    Declaration::factory()->lost()->phone()->create(['identifier' => '356938035643809']);

    $result = $this->verification->verify(Category::Phone, '35693 8035-643809'); // saisie avec espaces et tiret

    expect($result->outcome)->toBe(VerificationOutcome::Flagged)
        ->and($result->title())->toBe('Objet non recommandé')
        ->and($result->color())->toBe('red');
});

test('un objet trouvé encore disponible est signalé', function () {
    Declaration::factory()->found()->computer()->create(['identifier' => 'AA:BB:CC:DD:EE:FF']);

    expect($this->verification->verify(Category::Computer, 'aa-bb-cc-dd-ee-ff')->outcome)->toBe(VerificationOutcome::Flagged);
});

test('un fragment de numéro ne suffit jamais', function () {
    Declaration::factory()->lost()->phone()->create(['identifier' => '356938035643809']);

    expect($this->verification->verify(Category::Phone, '35693803564380')->outcome)->toBe(VerificationOutcome::Unknown);
});

test('la catégorie compte : même numéro dans une autre catégorie = inconnu', function () {
    Declaration::factory()->lost()->idDocument()->create(['identifier' => 'B123456789']);

    expect($this->verification->verify(Category::Phone, 'B123456789')->outcome)->toBe(VerificationOutcome::Unknown);
});

test('une perte retrouvée ou restituée ne signale plus l\'objet', function (DeclarationStatus $status) {
    withStatus(Declaration::factory()->lost()->phone()->create(['identifier' => '356938035643809']), $status);

    expect($this->verification->verify(Category::Phone, '356938035643809')->outcome)->toBe(VerificationOutcome::Unknown);
})->with([DeclarationStatus::Found, DeclarationStatus::Returned]);

test("la fiche C'est à moi de quelqu'un d'autre : objet non recommandé", function () {
    Declaration::factory()->mine()->phone()->create(['identifier' => '356938035643809']);

    $result = $this->verification->verify(Category::Phone, '356938035643809', User::factory()->create());

    expect($result->outcome)->toBe(VerificationOutcome::OwnedByOther)
        ->and($result->message())->toBe('Cet objet a déjà un propriétaire enregistré dans notre base de données.');
});

test("ma propre fiche C'est à moi : cet objet vous appartient", function () {
    $mine = Declaration::factory()->mine()->phone()->create(['identifier' => '356938035643809']);

    $result = $this->verification->verify(Category::Phone, '356938035643809', $mine->user);

    expect($result->outcome)->toBe(VerificationOutcome::Owner)
        ->and($result->color())->toBe('blue');
});

test("un signalement l'emporte toujours sur une fiche C'est à moi", function () {
    $mine = Declaration::factory()->mine()->phone()->create(['identifier' => '356938035643809']);
    Declaration::factory()->lost()->phone()->create(['identifier' => '356938035643809']);

    expect($this->verification->verify(Category::Phone, '356938035643809', $mine->user)->outcome)->toBe(VerificationOutcome::Flagged);
});

test("pièce d'identité : déclarée ou inconnue, sans notion d'objet recommandé", function () {
    Declaration::factory()->found()->idDocument(IdDocumentType::Cnib)->create(['identifier' => 'B123456789']);

    $declared = $this->verification->verify(Category::IdDocument, 'b123 456 789');
    $unknown = $this->verification->verify(Category::IdDocument, 'B999999999');

    expect($declared->title())->toBe('Pièce déclarée trouvée')
        ->and($declared->color())->toBe('amber')
        ->and($unknown->title())->toBe('Pièce inconnue');
});

test("une perte en cours l'emporte sur un objet trouvé déclaré après elle", function (DeclarationStatus $lossStatus) {
    $loss = withStatus(Declaration::factory()->lost()->phone()->create(['identifier' => '356938035643809', 'created_at' => now()->subDay()]), $lossStatus);
    $found = Declaration::factory()->found()->phone()->create(['identifier' => '356938035643809']);

    // Visiteur, tiers, et celui qui l'a déclaré trouvé : toujours « non recommandé »
    foreach ([null, User::factory()->create(), $found->user] as $viewer) {
        $result = $this->verification->verify(Category::Phone, '356938035643809', $viewer);

        expect($result->declaration->id)->toBe($loss->id)
            ->and($result->title())->toBe('Objet non recommandé')
            ->and($result->color())->toBe('red');
    }
})->with([DeclarationStatus::Searching, DeclarationStatus::InProgress]);

test("l'auteur de la perte voit que quelqu'un a trouvé son objet, quel que soit l'ordre", function (int $lossAgeInDays) {
    $loss = Declaration::factory()->lost()->phone()->create(['identifier' => '356938035643809', 'created_at' => now()->subDays($lossAgeInDays)]);
    $found = Declaration::factory()->found()->phone()->create(['identifier' => '356938035643809', 'created_at' => now()->subDays(2)]);

    expect($this->verification->verify(Category::Phone, '356938035643809', $loss->user)->declaration->id)->toBe($found->id);
})->with([1, 3]);
