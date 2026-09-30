<?php

use App\Enums\DeclarationStatus;
use App\Enums\IdDocumentType;
use App\Enums\RestitutionStatus;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Models\User;
use App\Notifications\RestitutionCompleted;
use App\Notifications\RestitutionStarted;
use Illuminate\Support\Facades\Notification;

/*
| Correspondances, restitution à double validation, retrouvé / remis en recherche :
| docs/regles-et-parcours.md, sections 5 à 9.
*/

beforeEach(function () {
    Notification::fake();
    $this->owner = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Ouédraogo']);
    $this->finder = User::factory()->create(['first_name' => 'Issa', 'last_name' => 'Sawadogo', 'phone' => '+22670112233', 'email' => 'issa@example.com']);
    $this->lost = Declaration::factory()->lost()->phone()->for($this->owner)->create(['title' => 'iPhone 13', 'identifier' => '356938035643809']);
    $this->found = Declaration::factory()->found()->phone()->for($this->finder)->create(['title' => 'Téléphone noir', 'identifier' => '356938035643809']);
});

function claim()
{
    return test()->actingAs(test()->owner)->post(route('citizen.matches.claim', [test()->lost, test()->found]));
}

describe('correspondances sur les cartes', function () {
    test('une perte recherchée affiche ses correspondances possibles, sans coordonnées', function () {
        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')
            ->assertSee('data-matches="1"', false)
            ->assertSee('1 correspondance possible')
            ->assertSee('Téléphone noir')
            ->assertSee("C'est mon objet", false)
            ->assertDontSee('issa@example.com')
            ->assertDontSee('+22670112233');
    });

    test('écarter : la correspondance ne revient plus', function () {
        $this->actingAs($this->owner)->post(route('citizen.matches.dismiss', [$this->lost, $this->found]))
            ->assertSessionHas('status');

        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')->assertDontSee('data-matches', false);
    });

    test("on ne peut pas répondre à la place du propriétaire de la perte", function () {
        $this->actingAs($this->finder)->post(route('citizen.matches.claim', [$this->lost, $this->found]))
            ->assertSessionHasErrors(['restitution' => 'Cette déclaration de perte ne vous appartient pas.']);

        expect(Restitution::count())->toBe(0);
    });

    test('on ne peut pas réclamer un objet qui ne correspond pas', function () {
        $other = Declaration::factory()->found()->phone()->create(['identifier' => '111111111111111']);

        $this->actingAs($this->owner)->post(route('citizen.matches.claim', [$this->lost, $other]))
            ->assertSessionHasErrors(['restitution' => 'Cet objet ne correspond pas à votre déclaration.']);
    });
});

describe('restitution à double validation', function () {
    test('"C\'est mon objet" lance la restitution et prévient le trouveur', function () {
        claim()->assertSessionHasNoErrors();

        $restitution = Restitution::sole();
        expect($restitution->status)->toBe(RestitutionStatus::Pending)
            ->and($this->lost->fresh()->status)->toBe(DeclarationStatus::InProgress)
            ->and($this->found->fresh()->status)->toBe(DeclarationStatus::InProgress);
        Notification::assertSentTo($this->finder, RestitutionStarted::class);
    });

    test('pas deux restitutions pour la même perte', function () {
        claim();
        claim()->assertSessionHasErrors(['restitution' => "Cette déclaration n'est plus en recherche."]);

        expect(Restitution::count())->toBe(1);
    });

    test('pendant la restitution, chaque partie voit les coordonnées de l\'autre', function () {
        claim();

        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')
            ->assertSee('Voir qui a retrouvé cet objet')
            ->assertSee('Issa Sawadogo')->assertSee('+22670112233')->assertSee('issa@example.com');
        $this->actingAs($this->finder)->get('/citoyen/objets-trouves')
            ->assertSee('Voir les coordonnées du propriétaire')
            ->assertSee('Awa Ouédraogo');
    });

    test('une seule confirmation ne suffit pas', function () {
        claim();
        $restitution = Restitution::sole();

        $this->actingAs($this->owner)->post(route('citizen.restitutions.confirm', $restitution))
            ->assertSessionHas('status', "Confirmé — en attente de la confirmation de l'autre partie.");

        expect($restitution->fresh()->status)->toBe(RestitutionStatus::Pending)
            ->and($this->lost->fresh()->status)->toBe(DeclarationStatus::InProgress);
    });

    test('les deux confirmations terminent la restitution et réactivent la fiche C\'est à moi', function () {
        $record = Declaration::factory()->mine()->phone()->for($this->owner)->create(['identifier' => '356938035643809']);
        $record->forceFill(['status' => DeclarationStatus::Lost])->save();
        $this->lost->mineDeclaration()->associate($record)->save();
        claim();
        $restitution = Restitution::sole();

        $this->actingAs($this->owner)->post(route('citizen.restitutions.confirm', $restitution));
        $this->actingAs($this->finder)->post(route('citizen.restitutions.confirm', $restitution))
            ->assertSessionHas('status', 'Restitution confirmée par les deux parties !');

        expect($restitution->fresh()->status)->toBe(RestitutionStatus::Completed)
            ->and($this->lost->fresh()->status)->toBe(DeclarationStatus::Returned)
            ->and($this->found->fresh()->status)->toBe(DeclarationStatus::Returned)
            ->and($record->fresh()->status)->toBe(DeclarationStatus::Owned);
        Notification::assertSentTo($this->owner, RestitutionCompleted::class, fn ($n) => $n->link === route('citizen.mine', absolute: false));
        Notification::assertSentTo($this->finder, RestitutionCompleted::class);
    });

    test("un tiers ne peut pas confirmer", function () {
        claim();

        $this->actingAs(User::factory()->create())->post(route('citizen.restitutions.confirm', Restitution::sole()))
            ->assertSessionHasErrors(['restitution' => 'Vous ne faites pas partie de cette restitution.']);
    });

    test('après la restitution, la perte quitte Objets perdus', function () {
        claim();
        $restitution = Restitution::sole();
        $this->actingAs($this->owner)->post(route('citizen.restitutions.confirm', $restitution));
        $this->actingAs($this->finder)->post(route('citizen.restitutions.confirm', $restitution));

        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')->assertDontSee('iPhone 13');
    });
});

describe('retrouvé / remis en recherche', function () {
    test('"Retrouvé" : la perte quitte la liste et la fiche redevient "À moi"', function () {
        $record = Declaration::factory()->mine()->phone()->for($this->owner)->create();
        $record->forceFill(['status' => DeclarationStatus::Lost])->save();
        $this->lost->mineDeclaration()->associate($record)->save();

        $this->actingAs($this->owner)->from('/citoyen/objets-perdus')
            ->post(route('citizen.declarations.mark-found', $this->lost))
            ->assertSessionMissing('suggest_record');

        expect($this->lost->fresh()->status)->toBe(DeclarationStatus::Found)
            ->and($record->fresh()->status)->toBe(DeclarationStatus::Owned);
        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')->assertDontSee('iPhone 13');
    });

    test("sans fiche, on propose de l'enregistrer dans C'est à moi, formulaire pré-rempli", function () {
        $this->actingAs($this->owner)->from('/citoyen/objets-perdus')
            ->post(route('citizen.declarations.mark-found', $this->lost))
            ->assertSessionHas('suggest_record', $this->lost->id);

        $this->actingAs($this->owner)->withSession(['suggest_record' => $this->lost->id])->get('/citoyen/objets-perdus')
            ->assertSee("Enregistrer dans C'est à moi", false);
        $this->actingAs($this->owner)->get(route('citizen.declare', ['type' => 'mine', 'from_lost' => $this->lost->id]))
            ->assertSee('value="iPhone 13"', false)
            ->assertSee('que vous avez retrouvé');
    });

    test("jamais de proposition C'est à moi pour une pièce d'identité", function () {
        $cnib = Declaration::factory()->lost()->idDocument(IdDocumentType::Cnib)->for($this->owner)->create();

        $this->actingAs($this->owner)->post(route('citizen.declarations.mark-found', $cnib))->assertSessionMissing('suggest_record');
    });

    test('remettre en recherche (erreur)', function () {
        $this->actingAs($this->owner)->post(route('citizen.declarations.mark-found', $this->lost));
        $this->actingAs($this->owner)->post(route('citizen.declarations.reopen', $this->lost))->assertSessionHas('status', 'Objet remis en recherche.');

        expect($this->lost->fresh()->status)->toBe(DeclarationStatus::Searching);
    });

    test('impossible de remettre en recherche si une autre perte est en cours pour ce numéro', function () {
        $this->actingAs($this->owner)->post(route('citizen.declarations.mark-found', $this->lost));
        Declaration::factory()->lost()->phone()->for($this->owner)->create(['identifier' => '356938035643809']);

        $this->actingAs($this->owner)->post(route('citizen.declarations.reopen', $this->lost))
            ->assertSessionHasErrors(['status' => 'Une autre déclaration de perte est déjà en cours pour cet objet.']);
    });

    test("on ne peut pas marquer retrouvée la perte de quelqu'un d'autre", function () {
        $this->actingAs($this->finder)->post(route('citizen.declarations.mark-found', $this->lost))->assertForbidden();
    });

    test('pas de "Retrouvé" pendant une restitution', function () {
        claim();

        $this->actingAs($this->owner)->post(route('citizen.declarations.mark-found', $this->lost))
            ->assertSessionHasErrors(['status' => 'Cette perte ne peut plus être marquée retrouvée.']);
    });
});
