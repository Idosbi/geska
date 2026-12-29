<?php

use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\IdDocumentType;
use App\Models\Declaration;
use App\Models\DeclarationEvent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
| "Je l'ai retrouvé" / "Je l'ai perdu" et historique de l'objet :
| docs/regles-et-parcours.md, section 5.
*/

beforeEach(function () {
    Notification::fake();
    Storage::fake('public');
    $this->owner = User::factory()->create();
});

function markFound(Declaration $loss, array $data = [])
{
    return test()->actingAs(test()->owner)->from('/citoyen/objets-perdus')
        ->post(route('citizen.declarations.mark-found', $loss), $data);
}

function loseAgain(Declaration $record, array $place = [])
{
    return test()->actingAs(test()->owner)->from('/citoyen/c-est-a-moi')
        ->post(route('citizen.declarations.lose-again', $record), $place + [
            'event_date' => now()->toDateString(), 'city' => 'Ouagadougou', 'location' => 'Grand Marché',
        ]);
}

describe("Je l'ai retrouvé", function () {
    test("avec une fiche C'est à moi : la fiche redevient « À moi », la perte quitte Objets perdus", function () {
        $record = Declaration::factory()->mine()->phone()->for($this->owner)->create(['title' => 'Tecno Camon']);
        $record->forceFill(['status' => DeclarationStatus::Lost])->save();
        $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create(['title' => 'Tecno Camon']);
        $loss->mineDeclaration()->associate($record)->save();

        markFound($loss)->assertSessionHas('status', "Objet retrouvé : il est de nouveau dans C'est à moi.");

        expect($loss->fresh()->status)->toBe(DeclarationStatus::Found)
            ->and($record->fresh()->status)->toBe(DeclarationStatus::Owned)
            ->and($this->owner->declarations()->ofType(DeclarationType::Mine)->count())->toBe(1);
        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')->assertDontSee('Tecno Camon');
    });

    test("sans fiche mais avec photo et numéro : la fiche est créée tout de suite", function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create([
            'title' => 'iPhone 13', 'identifier' => '356938035643809', 'photo_path' => 'declarations/iphone.jpg',
        ]);

        markFound($loss)->assertSessionHasNoErrors();

        $record = $loss->fresh()->mineDeclaration;
        expect($record->type)->toBe(DeclarationType::Mine)
            ->and($record->status)->toBe(DeclarationStatus::Owned)
            ->and($record->identifier)->toBe('356938035643809')
            ->and($record->photo_path)->toBe('declarations/iphone.jpg');
        $this->actingAs($this->owner)->get('/citoyen/c-est-a-moi')->assertSee('iPhone 13');
    });

    test('photo ou numéro manquants : demandés dans la fenêtre, rien ne change', function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create(['title' => 'iPhone 13', 'identifier' => null]);

        markFound($loss)->assertSessionHasErrorsIn('markFound'.$loss->id, ['identifier', 'photo']);
        expect($loss->fresh()->status)->toBe(DeclarationStatus::Searching);

        // La fenêtre se rouvre avec les champs manquants
        $this->actingAs($this->owner)->withViewErrors(['photo' => 'Ajoutez une photo'], 'markFound'.$loss->id)
            ->get(route('citizen.declarations.show', $loss))
            ->assertSee('name="identifier"', false)
            ->assertSee('name="photo"', false)
            ->assertSee('Ajoutez une photo');

        markFound($loss, ['identifier' => '123'])->assertSessionHasErrorsIn('markFound'.$loss->id, ['identifier']);

        markFound($loss, ['identifier' => '3569 3803 5643 809', 'photo' => UploadedFile::fake()->image('facture.jpg')])
            ->assertSessionHasNoErrors();

        $record = $loss->fresh()->mineDeclaration;
        expect($record->identifier)->toBe('356938035643809');
        Storage::disk('public')->assertExists($record->photo_path);
    });

    test("pièce d'identité : marquée retrouvée, jamais de fiche", function () {
        $cnib = Declaration::factory()->lost()->idDocument(IdDocumentType::Cnib)->for($this->owner)->create(['identifier' => 'B123456789']);

        markFound($cnib)->assertSessionHas('status', 'Pièce marquée retrouvée.');

        expect($cnib->fresh()->status)->toBe(DeclarationStatus::Found)
            ->and($this->owner->declarations()->ofType(DeclarationType::Mine)->count())->toBe(0);
        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')->assertSee('B123456789')->assertSee('Retrouvé');
    });

    test("on ne peut pas marquer retrouvée la perte de quelqu'un d'autre", function () {
        $loss = Declaration::factory()->lost()->create();

        markFound($loss)->assertNotFound();
    });

    test('pas de « Je l\'ai retrouvé » pendant une restitution', function () {
        $loss = Declaration::factory()->lost()->for($this->owner)->create(['status' => DeclarationStatus::InProgress]);

        markFound($loss)->assertSessionHasErrors(['status' => 'Cette perte ne peut plus être marquée retrouvée.']);
    });
});

describe("Je l'ai perdu", function () {
    beforeEach(function () {
        $this->record = Declaration::factory()->mine()->phone()->for($this->owner)->create([
            'title' => 'Tecno Camon', 'identifier' => '490154203237518',
        ]);
    });

    test('première perte : une déclaration est créée, l\'objet quitte C\'est à moi pour Objets perdus', function () {
        loseAgain($this->record, ['location' => 'Gare routière'])
            ->assertSessionHas('status', 'Objet déclaré perdu : il apparaît dans Objets perdus.');

        $loss = $this->record->lossDeclarations()->sole();
        expect($loss->status)->toBe(DeclarationStatus::Searching)
            ->and($loss->identifier)->toBe('490154203237518')
            ->and($loss->location)->toBe('Gare routière')
            ->and($this->record->fresh()->status)->toBe(DeclarationStatus::Lost);
        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')->assertSee('Tecno Camon');
        // Plus en sa possession : absent de C'est à moi (liste et compteur) tant qu'il est perdu
        $this->actingAs($this->owner)->get('/citoyen/c-est-a-moi')->assertDontSee('Tecno Camon')->assertSee('Aucun objet enregistré comme vôtre');
        expect(\App\Support\SpaceMenu::counts($this->owner))->toMatchArray(['mine' => 0, 'lost' => 1]);
    });

    test('retrouvé : l\'objet revient dans C\'est à moi', function () {
        loseAgain($this->record, ['location' => 'Gare routière']);
        markFound($this->record->lossDeclarations()->sole())->assertSessionHasNoErrors();

        $this->actingAs($this->owner)->get('/citoyen/c-est-a-moi')->assertSee('Tecno Camon');
        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')->assertDontSee('Tecno Camon');
        expect(\App\Support\SpaceMenu::counts($this->owner))->toMatchArray(['mine' => 1, 'lost' => 0]);
    });

    test('la fiche d\'un objet perdu reste consultable depuis sa perte, rangée sous Objets perdus', function () {
        loseAgain($this->record, ['location' => 'Gare routière']);
        $loss = $this->record->lossDeclarations()->sole();

        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $loss))
            ->assertSee(route('citizen.declarations.show', $this->record), false);
        $html = $this->actingAs($this->owner)->get(route('citizen.declarations.show', $this->record))->assertOk()
            ->assertSee('data-lost-record', false)->getContent();
        expect($html)->toMatch('/data-menu="lost"\s+aria-current="page"/');
    });

    test('après « Je l\'ai retrouvé », la même perte est rouverte avec la date et le lieu donnés', function () {
        loseAgain($this->record, ['location' => 'Gare routière']);
        $loss = $this->record->lossDeclarations()->sole();
        markFound($loss);

        loseAgain($this->record, ['location' => 'Université', 'city' => 'Koudougou']);

        expect($this->record->lossDeclarations()->count())->toBe(1)
            ->and($loss->fresh()->status)->toBe(DeclarationStatus::Searching)
            ->and($loss->fresh()->location)->toBe('Université')
            ->and($loss->fresh()->city)->toBe('Koudougou');
    });

    test('après une restitution, une nouvelle perte est créée', function () {
        loseAgain($this->record);
        $this->record->lossDeclarations()->sole()->forceFill(['status' => DeclarationStatus::Returned])->save();
        $this->record->refresh()->forceFill(['status' => DeclarationStatus::Owned])->save();

        loseAgain($this->record)->assertSessionHasNoErrors();

        expect($this->record->lossDeclarations()->count())->toBe(2);
    });

    test('la fenêtre est pré-remplie avec la date et le lieu de la dernière perte', function () {
        loseAgain($this->record, ['location' => 'Gare routière', 'city' => 'Kaya', 'event_date' => '2026-09-01']);
        markFound($this->record->lossDeclarations()->sole());

        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $this->record))
            ->assertSee('value="Gare routière"', false)
            ->assertSee('value="2026-09-01"', false)
            ->assertSee('<option value="Kaya" selected>', false);
    });

    test('date, ville et lieu sont obligatoires', function () {
        loseAgain($this->record, ['location' => '', 'city' => 'Paris', 'event_date' => now()->addDay()->toDateString()])
            ->assertSessionHasErrorsIn('loseAgain'.$this->record->id, ['location', 'city', 'event_date']);

        expect($this->record->fresh()->status)->toBe(DeclarationStatus::Owned);
    });

    test('déjà perdu : refusé ; fiche d\'un autre : interdit', function () {
        loseAgain($this->record);
        loseAgain($this->record)->assertSessionHasErrors(['status' => 'Cet objet est déjà déclaré perdu.']);

        loseAgain(Declaration::factory()->mine()->create())->assertNotFound();
    });
});

describe("historique de l'objet", function () {
    test('chaque changement de statut est daté, le même depuis la fiche et depuis la perte', function () {
        $record = Declaration::factory()->mine()->phone()->for($this->owner)->create(['title' => 'Tecno Camon']);

        $this->travelTo(now()->subDays(2));
        loseAgain($record, ['location' => 'Gare routière', 'city' => 'Kaya', 'event_date' => now()->toDateString()]);
        $this->travelBack();
        markFound($record->lossDeclarations()->sole());

        expect(DeclarationEvent::pluck('type')->all())->toBe([DeclarationEventType::Declared, DeclarationEventType::MarkedFound]);

        $expected = ['Historique', 'Déclaré perdu — Gare routière, Kaya', 'Déclaré retrouvé'];
        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $record))->assertSeeInOrder($expected);
        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $record->lossDeclarations()->sole()))->assertSeeInOrder($expected);
    });

    test("un objet enregistré après avoir été retrouvé garde l'historique de sa perte", function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create(['title' => 'iPhone 13', 'photo_path' => 'declarations/iphone.jpg']);
        $loss->recordEvent(DeclarationEventType::Declared, $this->owner, $loss->placeData());

        markFound($loss);

        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $loss->fresh()->mineDeclaration))->assertSeeInOrder([
            'Déclaré perdu', 'Déclaré retrouvé', "Enregistré dans C'est à moi après avoir été retrouvé",
        ]);
    });

    test("une déclaration publiée depuis le formulaire commence son historique", function () {
        $this->actingAs($this->owner)->post(route('citizen.declare.store'), [
            'type' => 'found', 'category' => 'phone', 'brand' => 'Samsung', 'identifier' => '356938035643809',
            'description' => 'Trouvé au marché', 'event_date' => now()->toDateString(), 'city' => 'Ouagadougou', 'location' => 'Marché',
        ])->assertSessionHasNoErrors();

        $found = $this->owner->declarations()->sole();
        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $found))->assertSee('Déclaré trouvé — Marché, Ouagadougou');
    });
});

test("après une restitution, le formulaire pré-rempli rattache la perte à la nouvelle fiche", function () {
    $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create(['title' => 'iPhone 13', 'identifier' => null, 'status' => DeclarationStatus::Returned]);

    $this->actingAs($this->owner)->get(route('citizen.declare', ['type' => 'mine', 'from_lost' => $loss->id]))
        ->assertSee('name="from_lost_id" value="'.$loss->id.'"', false);

    $this->actingAs($this->owner)->post(route('citizen.declare.store'), [
        'type' => 'mine', 'category' => 'phone', 'brand' => 'Apple', 'model' => 'iPhone 13', 'identifier' => '356938035643809',
        'photo' => UploadedFile::fake()->image('facture.jpg'), 'from_lost_id' => $loss->id,
    ])->assertSessionHasNoErrors();

    expect($loss->fresh()->mineDeclaration->identifier)->toBe('356938035643809');
    $this->actingAs($this->owner)->get('/citoyen/objets-perdus')->assertDontSee('iPhone 13');

    // Une seule fois
    $this->actingAs($this->owner)->post(route('citizen.declare.store'), [
        'type' => 'mine', 'category' => 'phone', 'brand' => 'Apple', 'model' => 'iPhone 13', 'identifier' => '490154203237518',
        'photo' => UploadedFile::fake()->image('facture.jpg'), 'from_lost_id' => $loss->id,
    ])->assertSessionHasErrors('from_lost_id');
});

describe("Je l'ai retrouvé quand quelqu'un l'a déclaré trouvé", function () {
    test('même numéro : restitution obligatoire, jamais « Je l\'ai retrouvé » seul', function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create(['identifier' => '356938035643809', 'photo_path' => 'declarations/iphone.jpg']);
        Declaration::factory()->found()->phone()->create(['identifier' => '356938035643809', 'title' => 'Téléphone noir']);

        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $loss))
            ->assertSee('data-recover', false)
            ->assertSee('le même numéro', false)
            ->assertSee('Lancer la restitution')
            ->assertDontSee('data-recover-self', false);

        markFound($loss)->assertSessionHasErrors('status');
        expect($loss->fresh()->status)->toBe(DeclarationStatus::Searching)
            ->and($loss->fresh()->mine_declaration_id)->toBeNull();
    });

    test('correspondance par le nom : on demande si c\'est la personne qui l\'a rendu', function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create(['title' => 'Tecno Spark', 'identifier' => null]);
        $found = Declaration::factory()->found()->phone()->create(['title' => 'Tecno Spark 10', 'identifier' => null]);

        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $loss))
            ->assertSee('Est-ce cette personne qui vous l', false)
            ->assertSee(route('citizen.matches.claim', [$loss, $found]), false)
            ->assertSee('data-recover-self', false);
    });

    test('« Oui » : la restitution est lancée, l\'objet attend la confirmation du propriétaire', function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create(['title' => 'Tecno Spark', 'identifier' => null]);
        $found = Declaration::factory()->found()->phone()->create(['title' => 'Tecno Spark 10', 'identifier' => null]);

        $this->actingAs($this->owner)->post(route('citizen.matches.claim', [$loss, $found]))->assertSessionHasNoErrors();

        expect($loss->fresh()->status)->toBe(DeclarationStatus::InProgress)
            ->and($loss->fresh()->mine_declaration_id)->toBeNull();
    });

    test('« Non, je l\'ai retrouvé moi-même » : enregistrement direct, l\'objet trouvé reste disponible', function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create(['title' => 'Tecno Spark', 'identifier' => null]);
        $found = Declaration::factory()->found()->phone()->create(['title' => 'Tecno Spark 10', 'identifier' => null]);

        markFound($loss, ['identifier' => '356938035643809', 'photo' => UploadedFile::fake()->image('facture.jpg')])->assertSessionHasNoErrors();

        expect($loss->fresh()->mineDeclaration)->not->toBeNull()
            ->and($found->fresh()->status)->toBe(DeclarationStatus::Found);
    });

    test('sans correspondance, pas de question', function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create();

        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $loss))
            ->assertSee(route('citizen.declarations.mark-found', $loss), false)
            ->assertDontSee('data-recover', false);
    });
});

describe("suppression d'une perte liée à une fiche C'est à moi", function () {
    beforeEach(function () {
        $this->record = Declaration::factory()->mine()->phone()->for($this->owner)->create(['title' => 'Tecno Camon']);
        loseAgain($this->record)->assertSessionHasNoErrors();
        $this->loss = $this->record->lossDeclarations()->sole();
    });

    test("par son auteur : la fiche redevient « À moi » et peut être redéclarée perdue", function () {
        expect($this->record->fresh()->status)->toBe(DeclarationStatus::Lost);

        $this->actingAs($this->owner)->delete(route('citizen.declarations.destroy', $this->loss))->assertRedirect();

        expect($this->record->fresh()->status)->toBe(DeclarationStatus::Owned);
        $this->get('/citoyen/c-est-a-moi')->assertSee('Tecno Camon');
        loseAgain($this->record)->assertSessionHasNoErrors();
        expect($this->record->fresh()->status)->toBe(DeclarationStatus::Lost);
    });

    test("par l'équipe : la fiche redevient « À moi », puis « perdue » si la perte est restaurée", function () {
        $this->actingAs(User::factory()->admin()->create());

        $this->delete(route('admin.declarations.destroy', $this->loss), ['reason' => 'Déclaration en double'])->assertSessionHasNoErrors();
        expect($this->record->fresh()->status)->toBe(DeclarationStatus::Owned);

        $this->post(route('admin.trash.restore', $this->loss))->assertSessionHasNoErrors();
        expect($this->record->fresh()->status)->toBe(DeclarationStatus::Lost);
    });

    test("vider la corbeille d'une ancienne perte ne touche pas à une fiche reperdue depuis", function () {
        $this->loss->delete();
        loseAgain($this->record->fresh())->assertSessionHasNoErrors();

        $this->loss->forceDelete();

        expect($this->record->fresh()->status)->toBe(DeclarationStatus::Lost);
    });
});
