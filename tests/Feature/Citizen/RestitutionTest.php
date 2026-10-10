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
| Correspondances, restitution confirmée par le seul propriétaire, retrouvé / remis en recherche :
| docs/regles-et-parcours.md, sections 5 à 9.
*/

beforeEach(function () {
    Notification::fake();
    $this->owner = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Ouédraogo']);
    $this->finder = User::factory()->create(['first_name' => 'Issa', 'last_name' => 'Sawadogo', 'phone' => '+22670112233', 'email' => 'issa@example.com']);
    $this->lost = Declaration::factory()->lost()->phone()->for($this->owner)->create(['title' => 'iPhone 13', 'brand' => 'Apple', 'model' => 'iPhone 13', 'identifier' => '356938035643809']);
    $this->found = Declaration::factory()->found()->phone()->for($this->finder)->create(['title' => 'Téléphone noir', 'identifier' => '356938035643809']);
});

function completeRestitution(): void
{
    claim();
    $restitution = Restitution::sole();
    test()->actingAs(test()->owner)->post(route('citizen.restitutions.confirm', $restitution));
}

function claim()
{
    return test()->actingAs(test()->owner)->post(route('citizen.matches.claim', [test()->lost, test()->found]));
}

describe('correspondances', function () {
    test('la carte signale les correspondances ; la page détails les montre, sans coordonnées', function () {
        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')
            ->assertSee('data-matches="1"', false)
            ->assertSee('1 correspondance possible')
            ->assertDontSee('Téléphone noir');

        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $this->lost))
            ->assertSee('data-matches="1"', false)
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
        // Introuvable, pas « ne vous appartient pas » : on ne confirme pas que la perte existe
        $this->actingAs($this->finder)->post(route('citizen.matches.claim', [$this->lost, $this->found]))->assertNotFound();
        $this->actingAs($this->finder)->post(route('citizen.matches.dismiss', [$this->lost, $this->found]))->assertNotFound();

        expect(Restitution::count())->toBe(0);
    });

    test('on ne peut pas réclamer un objet qui ne correspond pas : même réponse qu\'un objet déjà réclamé', function () {
        $other = Declaration::factory()->found()->phone()->create(['identifier' => '111111111111111']);

        $this->actingAs($this->owner)->post(route('citizen.matches.claim', [$this->lost, $other]))
            ->assertSessionHasErrors(['restitution' => "Cet objet n'est plus disponible pour une restitution."]);
        expect(Restitution::count())->toBe(0);
    });
});

describe('restitution confirmée par le propriétaire', function () {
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

        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $this->lost))
            ->assertSee('A retrouvé cet objet')
            ->assertSee('Issa Sawadogo')->assertSee('+22670112233')->assertSee('issa@example.com');
        $this->actingAs($this->finder)->get(route('citizen.declarations.show', $this->found))
            ->assertSee("Propriétaire de l'objet")
            ->assertSee('Awa Ouédraogo');
        // Jamais sur les listes
        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')->assertDontSee('issa@example.com');
    });

    test('le trouveur ne peut pas confirmer : la restitution reste en cours', function () {
        claim();
        $restitution = Restitution::sole();

        $this->actingAs($this->finder)->post(route('citizen.restitutions.confirm', $restitution))
            ->assertSessionHasErrors(['restitution' => "C'est le propriétaire de l'objet qui confirme l'avoir récupéré."]);

        expect($restitution->fresh()->status)->toBe(RestitutionStatus::Pending)
            ->and($restitution->fresh()->found_confirmed_at)->toBeNull()
            ->and($this->lost->fresh()->status)->toBe(DeclarationStatus::InProgress)
            ->and($this->found->fresh()->status)->toBe(DeclarationStatus::InProgress);
        Notification::assertNotSentTo($this->owner, RestitutionCompleted::class);
    });

    test('le trouveur ne voit aucun bouton de confirmation', function () {
        claim();

        $this->actingAs($this->finder)->get(route('citizen.declarations.show', $this->found))
            ->assertDontSee('data-confirm-restitution', false)
            ->assertSee("Vous n'avez rien à confirmer");
        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $this->lost))
            ->assertSee('data-confirm-restitution', false);
    });

    test('la confirmation du propriétaire termine la restitution et réactive la fiche C\'est à moi', function () {
        $record = Declaration::factory()->mine()->phone()->for($this->owner)->create(['identifier' => '356938035643809']);
        $record->forceFill(['status' => DeclarationStatus::Lost])->save();
        $this->lost->mineDeclaration()->associate($record)->save();
        claim();
        $restitution = Restitution::sole();

        $this->actingAs($this->owner)->post(route('citizen.restitutions.confirm', $restitution))
            ->assertSessionHas('status', 'Restitution terminée : vous avez confirmé avoir récupéré votre objet.');

        expect($restitution->fresh()->status)->toBe(RestitutionStatus::Completed)
            ->and($restitution->fresh()->lost_confirmed_at)->not->toBeNull()
            ->and($restitution->fresh()->found_confirmed_at)->toBeNull()
            ->and($this->lost->fresh()->status)->toBe(DeclarationStatus::Returned)
            ->and($this->found->fresh()->status)->toBe(DeclarationStatus::Returned)
            ->and($record->fresh()->status)->toBe(DeclarationStatus::Owned);
        Notification::assertSentTo($this->owner, RestitutionCompleted::class, fn ($n) => $n->link === route('citizen.mine', absolute: false));
        Notification::assertSentTo($this->finder, RestitutionCompleted::class);
    });

    test("un tiers ne peut pas confirmer", function () {
        claim();

        $this->actingAs(User::factory()->create())->post(route('citizen.restitutions.confirm', Restitution::sole()))
            ->assertNotFound();
        expect(Restitution::sole()->status)->toBe(RestitutionStatus::Pending);
    });

    test("avec photo et numéro, l'objet restitué est enregistré tout seul dans C'est à moi", function () {
        $this->lost->forceFill(['photo_path' => 'declarations/exemple-preuve.svg'])->save();
        completeRestitution();

        $record = $this->lost->fresh()->mineDeclaration;
        expect($record)->not->toBeNull()
            ->and($record->status)->toBe(DeclarationStatus::Owned)
            ->and($record->identifier)->toBe('356938035643809');
        Notification::assertSentTo($this->owner, RestitutionCompleted::class, fn ($n) => $n->link === route('citizen.mine', absolute: false));
        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')->assertDontSee('iPhone 13');
        $this->actingAs($this->owner)->get('/citoyen/c-est-a-moi')->assertSee('iPhone 13');
    });

    test("sans photo, la notification propose de l'enregistrer, formulaire pré-rempli ; la perte reste visible", function () {
        completeRestitution();

        expect($this->lost->fresh()->mine_declaration_id)->toBeNull();
        $link = route('citizen.declare', ['type' => 'mine', 'from_lost' => $this->lost->id], absolute: false);
        Notification::assertSentTo($this->owner, RestitutionCompleted::class, fn ($n) => $n->link === $link);
        $this->actingAs($this->owner)->get('/citoyen/objets-perdus')->assertSee('iPhone 13')->assertSee('Restitué');
        $this->actingAs($this->owner)->get($link)
            ->assertSee('value="iPhone 13"', false);
    });

    test("jamais de fiche C'est à moi pour une pièce d'identité", function () {
        $this->lost = Declaration::factory()->lost()->idDocument(IdDocumentType::Cnib)->for($this->owner)->create(['identifier' => 'B123456789']);
        $this->found = Declaration::factory()->found()->idDocument(IdDocumentType::Cnib)->for($this->finder)->create(['identifier' => 'B123456789']);
        completeRestitution();

        expect($this->lost->fresh()->mine_declaration_id)->toBeNull();
        Notification::assertSentTo($this->owner, RestitutionCompleted::class, fn ($n) => $n->link === route('citizen.declarations.show', $this->lost, absolute: false));
    });

    test("le trouveur retrouve l'objet dans Objets restitués", function () {
        completeRestitution();

        Notification::assertSentTo($this->finder, RestitutionCompleted::class, fn ($n) => $n->link === route('citizen.returned', absolute: false));
        $this->actingAs($this->finder)->get('/citoyen/objets-trouves')->assertDontSee('Téléphone noir');
        $this->actingAs($this->finder)->get('/citoyen/objets-restitues')->assertSee('Téléphone noir');
    });

    test("l'historique de l'objet retrace la restitution", function () {
        completeRestitution();

        $this->actingAs($this->owner)->get(route('citizen.declarations.show', $this->lost))->assertSeeInOrder([
            'Restitution lancée', 'Vous avez confirmé avoir récupéré votre objet', 'Restitution terminée',
        ]);
    });
});
