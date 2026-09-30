<?php

use App\Enums\DeclarationStatus;
use App\Enums\IdDocumentType;
use App\Models\Declaration;
use App\Models\User;

/*
| Listes de l'autorité en tableau (filtres, tri, 25 par page) ; cartes paginées
| pour le citoyen (docs/regles-et-parcours.md, sections 12 et 15).
*/

beforeEach(function () {
    $this->authority = User::factory()->authority()->create();
});

function seized(User $authority, array $attributes = []): Declaration
{
    return Declaration::factory()->found()->idDocument(IdDocumentType::Cnib)->for($authority)
        ->create(['is_official' => true, ...$attributes]);
}

test("l'autorité voit ses objets en tableau, chaque ligne mène à la page détails", function () {
    $cnib = seized($this->authority, ['identifier' => 'B123456789', 'city' => 'Koudougou']);

    $this->actingAs($this->authority)->get('/autorite/objets-trouves')->assertOk()
        ->assertSee('data-table', false)
        ->assertSee('data-row="'.$cnib->id.'"', false)
        ->assertSee('B123456789')
        ->assertSee('Koudougou')
        ->assertSee(route('authority.declarations.show', $cnib), false)
        ->assertDontSee('data-declaration=', false); // pas de cartes
});

test('25 lignes par page, filtres conservés', function () {
    foreach (range(1, 27) as $i) {
        seized($this->authority, ['city' => 'Ouagadougou']);
    }

    $response = $this->actingAs($this->authority)->get('/autorite/objets-trouves?city=Ouagadougou')
        ->assertSee('Page 1 sur 2')
        ->assertSee('city=Ouagadougou&amp;page=2', false);

    expect(substr_count($response->getContent(), 'data-row='))->toBe(25);
});

test('recherche par numéro, quelle que soit la saisie', function () {
    seized($this->authority, ['identifier' => 'B123456789']);
    seized($this->authority, ['identifier' => 'B987654321']);

    $this->actingAs($this->authority)->get('/autorite/objets-trouves?q='.urlencode('b 1234-56789'))
        ->assertSee('data-total="1"', false)
        ->assertSee('B123456789')
        ->assertDontSee('B987654321');
});

test('tri par date : plus récents ou plus anciens', function () {
    seized($this->authority, ['identifier' => 'A11111111', 'created_at' => now()->subDays(5)]);
    seized($this->authority, ['identifier' => 'Z99999999', 'created_at' => now()]);

    $recent = $this->actingAs($this->authority)->get('/autorite/objets-trouves')->getContent();
    $old = $this->actingAs($this->authority)->get('/autorite/objets-trouves?tri=ancien')->getContent();

    expect(strpos($recent, 'Z99999999'))->toBeLessThan(strpos($recent, 'A11111111'))
        ->and(strpos($old, 'A11111111'))->toBeLessThan(strpos($old, 'Z99999999'));
});

test('la colonne Suivi signale correspondances et restitutions', function () {
    $loss = Declaration::factory()->lost()->phone()->for($this->authority)->create(['identifier' => '356938035643809', 'is_official' => true]);
    Declaration::factory()->found()->phone()->create(['identifier' => '356938035643809']);
    Declaration::factory()->lost()->for($this->authority)->create(['status' => DeclarationStatus::InProgress]);

    $this->actingAs($this->authority)->get('/autorite/objets-perdus')
        ->assertSee('1 correspondance')
        ->assertSee('Restitution en cours');
});

test('Tous mes signalements en tableau, sans les objets des citoyens', function () {
    $owner = User::factory()->create(['first_name' => 'Moussa', 'last_name' => 'Traoré']);
    Declaration::factory()->lost()->phone()->for($owner)->create();
    seized($this->authority);

    $this->actingAs($this->authority)->get('/autorite/parcourir')
        ->assertSee('data-table', false)
        ->assertSee('data-total="1"', false)
        ->assertDontSee('Moussa Traoré');
});

test('le citoyen garde les cartes, 12 par page', function () {
    $citizen = User::factory()->create();
    Declaration::factory()->count(14)->lost()->for($citizen)->create();

    $response = $this->actingAs($citizen)->get('/citoyen/objets-perdus')
        ->assertDontSee('data-table', false)
        ->assertSee('Page 1 sur 2');

    expect(substr_count($response->getContent(), 'data-declaration='))->toBe(12);
});
