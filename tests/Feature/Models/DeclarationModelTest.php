<?php

use App\Enums\Category;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\IdDocumentType;
use App\Enums\RestitutionStatus;
use App\Enums\Role;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Models\User;
use Illuminate\Database\QueryException;

/*
| Modèle de données : docs/regles-et-parcours.md, sections 2 à 7.
*/

test('le numéro est enregistré normalisé, quel que soit l\'ordre de saisie des champs', function () {
    $declaration = new Declaration;
    $declaration->identifier = 'b123 456-789';   // avant la catégorie
    $declaration->forceFill([
        'user_id' => User::factory()->create()->id,
        'type' => DeclarationType::Lost,
        'category' => Category::IdDocument,
        'id_document_type' => IdDocumentType::Cnib,
        'status' => DeclarationStatus::Searching,
        'title' => 'CNIB',
    ])->save();

    expect($declaration->fresh()->identifier)->toBe('B123456789');
});

test('une adresse MAC saisie avec des tirets est enregistrée au format AA:BB:...', function () {
    $declaration = Declaration::factory()->computer()->create(['identifier' => 'aa-bb-cc-dd-ee-ff']);

    expect($declaration->fresh()->identifier)->toBe('AA:BB:CC:DD:EE:FF');
});

test('les champs sont restitués sous forme d\'Enums', function () {
    $declaration = Declaration::factory()->idDocument(IdDocumentType::Passport)->found()->create()->fresh();

    expect($declaration->type)->toBe(DeclarationType::Found)
        ->and($declaration->category)->toBe(Category::IdDocument)
        ->and($declaration->id_document_type)->toBe(IdDocumentType::Passport)
        ->and($declaration->status)->toBe(DeclarationStatus::Found)
        ->and($declaration->categoryLabel())->toBe("Pièce d'identité — Passeport")
        ->and($declaration->statusLabel())->toBe('Trouvé');
});

test('le statut et le signalement officiel ne sont pas assignables en masse', function () {
    $declaration = new Declaration(['status' => 'returned', 'is_official' => true, 'user_id' => 99]);

    expect($declaration->status)->toBeNull()
        ->and($declaration->is_official)->toBeNull()
        ->and($declaration->user_id)->toBeNull();
});

test('Objets perdus ne compte que les pertes en cours', function () {
    $user = User::factory()->create();
    Declaration::factory()->lost()->for($user)->create();                                                  // recherché
    Declaration::factory()->lost()->for($user)->create()->forceFill(['status' => DeclarationStatus::InProgress])->save();
    Declaration::factory()->lost()->for($user)->create()->forceFill(['status' => DeclarationStatus::Found])->save();
    Declaration::factory()->lost()->for($user)->create()->forceFill(['status' => DeclarationStatus::Returned])->save();
    Declaration::factory()->found()->for($user)->create();

    expect($user->declarations()->activeLoss()->count())->toBe(2);
});

test('une perte est liée à la fiche C\'est à moi dont elle provient', function () {
    $mine = Declaration::factory()->mine()->create();
    $loss = Declaration::factory()->lost()->for($mine->user)->create();
    $loss->mineDeclaration()->associate($mine)->save();

    expect($mine->lossDeclarations()->first()->is($loss))->toBeTrue();

    // Fiche mise à la corbeille (équipe GesKa) : le lien est gardé, la restauration la retrouve intacte
    $mine->delete();
    expect($loss->fresh()->mine_declaration_id)->toBe($mine->id);

    // Fiche effacée pour de bon : la perte reste, le lien est simplement retiré
    $mine->forceDelete();
    expect($loss->fresh()->mine_declaration_id)->toBeNull();
});

test('supprimer un compte supprime ses déclarations', function () {
    $user = User::factory()->create();
    Declaration::factory()->count(3)->for($user)->create();

    $user->delete();

    expect(Declaration::count())->toBe(0);
});

test('une correspondance écartée n\'est enregistrée qu\'une fois', function () {
    $lost = Declaration::factory()->lost()->create();
    $found = Declaration::factory()->found()->create();

    $lost->dismissedMatches()->attach($found);

    expect($lost->dismissedMatches()->pluck('declarations.id')->all())->toBe([$found->id])
        ->and(fn () => $lost->dismissedMatches()->attach($found))->toThrow(QueryException::class);
});

test('une restitution relie une perte et un objet trouvé', function () {
    $lost = Declaration::factory()->lost()->create();
    $found = Declaration::factory()->found()->create();

    $restitution = new Restitution;
    $restitution->forceFill([
        'lost_declaration_id' => $lost->id,
        'found_declaration_id' => $found->id,
        'initiated_by' => $lost->user_id,
    ])->save();
    $restitution->refresh();

    expect($restitution->status)->toBe(RestitutionStatus::Pending)
        ->and($restitution->isCompleted())->toBeFalse()
        ->and($lost->restitutionAsLost->is($restitution))->toBeTrue()
        ->and($found->restitutionAsFound->is($restitution))->toBeTrue();
});

test('rôles et nom affiché', function () {
    $citizen = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Ouédraogo']);
    $authority = User::factory()->authority()->create();
    $admin = User::factory()->admin()->create();

    expect($citizen->isCitizen())->toBeTrue()
        ->and($citizen->name)->toBe('Awa Ouédraogo')
        ->and($citizen->initials)->toBe('AO')
        ->and($authority->role)->toBe(Role::Authority)
        ->and($authority->name)->toStartWith('Police Nationale')
        ->and($admin->name)->toBe('Administrateur');
});

test('le rôle n\'est pas assignable en masse', function () {
    expect((new User(['role' => 'admin']))->isAdmin())->toBeFalse();
});

test('en mode strict, une valeur trop longue provoque une erreur au lieu d\'être tronquée', function () {
    Declaration::factory()->create(['city' => str_repeat('x', 61)]);
})->throws(QueryException::class);
