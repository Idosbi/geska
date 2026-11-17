<?php

use App\Enums\DeclarationStatus;
use App\Enums\IdDocumentType;
use App\Models\Declaration;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/*
| Listes, détail et suppression : docs/regles-et-parcours.md, sections 4, 5 et 12.
*/

beforeEach(function () {
    $this->citizen = User::factory()->create();
});

function setStatus(Declaration $declaration, DeclarationStatus $status): Declaration
{
    $declaration->forceFill(['status' => $status])->save();

    return $declaration;
}

test('chaque liste ne montre que mes déclarations de ce type', function (string $url, string $type) {
    $mine = Declaration::factory()->{$type}()->for($this->citizen)->create(['title' => 'Le mien']);
    Declaration::factory()->{$type}()->create(['title' => "Celui d'un autre"]);
    $otherType = $type === 'lost' ? 'found' : 'lost';
    Declaration::factory()->{$otherType}()->for($this->citizen)->create(['title' => 'Autre type']);

    $this->actingAs($this->citizen)->get($url)->assertOk()
        ->assertSee('Le mien')
        ->assertDontSee("Celui d'un autre")
        ->assertDontSee('Autre type')
        ->assertSee('data-declaration="'.$mine->id.'"', false);
})->with([
    ['/citoyen/objets-perdus', 'lost'],
    ['/citoyen/objets-trouves', 'found'],
    ['/citoyen/c-est-a-moi', 'mine'],
]);

test('Objets perdus : une perte close quitte la liste quand l\'objet est revenu dans C\'est à moi', function () {
    $record = Declaration::factory()->mine()->for($this->citizen)->create(['title' => 'Ma fiche']);
    $linked = fn (string $title, DeclarationStatus $status) => setStatus(
        Declaration::factory()->lost()->for($this->citizen)->create(['title' => $title])->mineDeclaration()->associate($record), $status);

    Declaration::factory()->lost()->for($this->citizen)->create(['title' => 'Toujours recherché']);
    setStatus(Declaration::factory()->lost()->for($this->citizen)->create(['title' => 'En restitution']), DeclarationStatus::InProgress);
    $linked('Retrouvé par moi', DeclarationStatus::Found);
    $linked('Déjà restitué', DeclarationStatus::Returned);
    // Close mais sans fiche (pièce d'identité, restitution pas encore enregistrée) : reste visible
    setStatus(Declaration::factory()->lost()->for($this->citizen)->create(['title' => 'Restitué sans fiche']), DeclarationStatus::Returned);

    $html = $this->actingAs($this->citizen)->get('/citoyen/objets-perdus')
        ->assertSee('Toujours recherché')
        ->assertSee('En restitution')
        ->assertDontSee('Retrouvé par moi')
        ->assertDontSee('Déjà restitué')
        ->getContent();

    // Close sans fiche : pas dans la liste principale, mais dans « Pertes clôturées »
    [$main, $closed] = explode('data-closed=', $html, 2);
    expect($main)->not->toContain('Restitué sans fiche')
        ->and($closed)->toContain('Restitué sans fiche')
        ->and($closed)->toContain('Pertes clôturées (1)');
});

test('Objets trouvés / Objets restitués : un objet trouvé passe de l\'un à l\'autre, jamais mes propres pertes', function () {
    Declaration::factory()->found()->for($this->citizen)->create(['title' => 'En attente']);
    setStatus(Declaration::factory()->found()->for($this->citizen)->create(['title' => 'En remise']), DeclarationStatus::InProgress);
    setStatus(Declaration::factory()->found()->for($this->citizen)->create(['title' => 'Rendu']), DeclarationStatus::Returned);
    setStatus(Declaration::factory()->lost()->for($this->citizen)->create(['title' => 'Ma perte restituée']), DeclarationStatus::Returned);

    $this->actingAs($this->citizen)->get('/citoyen/objets-trouves')
        ->assertSee('En attente')->assertSee('En remise')->assertDontSee('Rendu');
    $this->actingAs($this->citizen)->get('/citoyen/objets-restitues')->assertOk()
        ->assertSee('Rendu')
        ->assertDontSee('En attente')
        ->assertDontSee('Ma perte restituée');
});

test('la carte affiche le badge, la catégorie et le numéro', function () {
    Declaration::factory()->lost()->idDocument(IdDocumentType::Cnib)->for($this->citizen)->create(['identifier' => 'B123456789']);

    $this->actingAs($this->citizen)->get('/citoyen/objets-perdus')
        ->assertSee('Recherché')
        ->assertSee("Pièce d'identité — CNIB")
        ->assertSee('N° CNIB')
        ->assertSee('B123456789');
});

test('liste vide : message et lien pour déclarer', function () {
    $this->actingAs($this->citizen)->get('/citoyen/c-est-a-moi')
        ->assertSee('Aucun objet enregistré comme vôtre')
        ->assertSee('Faire une déclaration');
});

test('le détail de l\'objet montre la description (preuve de possession pour une fiche)', function () {
    $mine = Declaration::factory()->mine()->for($this->citizen)->create(['description' => 'Facture Orange du 12 mai']);

    $this->actingAs($this->citizen)->get('/citoyen/c-est-a-moi')
        ->assertSee(route('citizen.declarations.show', $mine), false)
        ->assertDontSee('Facture Orange du 12 mai');

    $this->actingAs($this->citizen)->get(route('citizen.declarations.show', $mine))->assertOk()
        ->assertSee('Preuve de possession')
        ->assertSee('Facture Orange du 12 mai')
        ->assertSee('Agrandir');
});

describe('suppression', function () {
    test('je peux supprimer ma déclaration', function () {
        $declaration = Declaration::factory()->lost()->for($this->citizen)->create();

        $this->actingAs($this->citizen)->from('/citoyen/objets-perdus')
            ->delete(route('citizen.declarations.destroy', $declaration))
            ->assertRedirect('/citoyen/objets-perdus')
            ->assertSessionHas('status', 'Déclaration supprimée.');

        expect($declaration->fresh())->toBeNull();
    });

    test("je ne peux pas supprimer la déclaration de quelqu'un d'autre", function () {
        $declaration = Declaration::factory()->lost()->create();

        $this->actingAs($this->citizen)->delete(route('citizen.declarations.destroy', $declaration))->assertNotFound();

        expect($declaration->fresh())->not->toBeNull();
    });

    test('impossible pendant ou après une restitution', function (DeclarationStatus $status) {
        $declaration = setStatus(Declaration::factory()->lost()->for($this->citizen)->create(), $status);

        $this->actingAs($this->citizen)->delete(route('citizen.declarations.destroy', $declaration))->assertForbidden();
    })->with([DeclarationStatus::InProgress, DeclarationStatus::Returned]);

    test("impossible pour une fiche C'est à moi dont l'objet est déclaré perdu", function () {
        $mine = setStatus(Declaration::factory()->mine()->for($this->citizen)->create(), DeclarationStatus::Lost);

        $this->actingAs($this->citizen)->delete(route('citizen.declarations.destroy', $mine))->assertForbidden();
    });

    test('le bouton supprimer n\'apparaît que si la suppression est permise', function () {
        $deletable = Declaration::factory()->lost()->for($this->citizen)->create();
        $locked = setStatus(Declaration::factory()->lost()->for($this->citizen)->create(), DeclarationStatus::InProgress);

        $this->actingAs($this->citizen)->get(route('citizen.declarations.show', $deletable))
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('Supprimer cette déclaration ?');
        $this->actingAs($this->citizen)->get(route('citizen.declarations.show', $locked))
            ->assertDontSee('name="_method" value="DELETE"', false);
    });

    test('depuis la page détails, la suppression ramène à la liste', function () {
        $declaration = Declaration::factory()->found()->for($this->citizen)->create();

        // Un objet trouvé demande la raison de sa suppression (FoundDeletionTest)
        $this->actingAs($this->citizen)->from(route('citizen.declarations.show', $declaration))
            ->delete(route('citizen.declarations.destroy', $declaration), ['reason' => 'mistake'])
            ->assertRedirect(route('citizen.found'));
    });

    test("la photo n'est effacée du disque que si plus aucune déclaration ne l'utilise", function () {
        Storage::fake('public');
        Storage::disk('public')->put('declarations/partagee.jpg', 'photo');
        $mine = Declaration::factory()->mine()->for($this->citizen)->create(['photo_path' => 'declarations/partagee.jpg']);
        $loss = Declaration::factory()->lost()->for($this->citizen)->create(['photo_path' => 'declarations/partagee.jpg']);

        $this->actingAs($this->citizen)->delete(route('citizen.declarations.destroy', $loss));
        Storage::disk('public')->assertExists('declarations/partagee.jpg');

        $this->actingAs($this->citizen)->delete(route('citizen.declarations.destroy', $mine));
        Storage::disk('public')->assertMissing('declarations/partagee.jpg');
    });
});

describe('pertes clôturées', function () {
    test("pièce d'identité restituée : dans « Pertes clôturées », sans proposition C'est à moi", function () {
        setStatus(Declaration::factory()->lost()->idDocument(IdDocumentType::Passport)->for($this->citizen)->create(), DeclarationStatus::Returned);

        $this->actingAs($this->citizen)->get('/citoyen/objets-perdus')
            ->assertSee('data-closed="1"', false)
            ->assertSee('Aucune perte en cours')
            ->assertDontSee('data-register-mine', false);
    });

    test("téléphone restitué sans photo : proposé à l'enregistrement, depuis la liste et la page détails", function () {
        $phone = setStatus(Declaration::factory()->lost()->phone()->for($this->citizen)->create(['photo_path' => null]), DeclarationStatus::Returned);
        $register = route('citizen.declare', ['type' => 'mine', 'from_lost' => $phone->id]);

        $this->actingAs($this->citizen)->get('/citoyen/objets-perdus')->assertSee($register);
        $this->actingAs($this->citizen)->get(route('citizen.declarations.show', $phone))
            ->assertSee($register)
            ->assertSee("Enregistrer dans C'est à moi", false);
    });

    test('le compteur Objets perdus ne compte que les pertes en cours', function () {
        Declaration::factory()->lost()->for($this->citizen)->create();
        setStatus(Declaration::factory()->lost()->idDocument()->for($this->citizen)->create(), DeclarationStatus::Returned);

        expect($this->actingAs($this->citizen)->get('/citoyen')->getContent())->toContain('data-count="lost">1<');
    });

    test('aucun bloc quand rien n\'est clôturé', function () {
        Declaration::factory()->lost()->for($this->citizen)->create();

        $this->actingAs($this->citizen)->get('/citoyen/objets-perdus')->assertDontSee('data-closed', false);
    });
});
