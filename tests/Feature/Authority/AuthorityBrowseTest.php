<?php

use App\Enums\DeclarationStatus;
use App\Enums\IdDocumentType;
use App\Models\Declaration;
use App\Models\User;

/*
| Parcourir intégré et vérification de l'autorité : numéros et coordonnées des
| déclarants (docs/regles-et-parcours.md, sections 9 et 15).
*/

beforeEach(function () {
    $this->authority = User::factory()->authority()->create();
    $this->owner = User::factory()->create([
        'first_name' => 'Moussa', 'last_name' => 'Traoré', 'phone' => '+22670998877', 'email' => 'moussa@example.com',
    ]);
});

describe('Tous mes signalements', function () {
    test("seulement les objets déclarés par le service, perdus et trouvés, tous statuts", function () {
        $lost = Declaration::factory()->lost()->phone()->for($this->authority)->create(['title' => 'Téléphone volé signalé', 'is_official' => true]);
        Declaration::factory()->found()->for($this->authority)->create(['title' => 'Pièce rendue', 'status' => DeclarationStatus::Returned, 'is_official' => true]);
        Declaration::factory()->lost()->phone()->for($this->owner)->create(['title' => 'Perte d\'un citoyen']);

        $this->actingAs($this->authority)->get('/autorite/parcourir')->assertOk()
            ->assertSee('Tous mes signalements')
            ->assertSee('Téléphone volé signalé')
            ->assertSee('Pièce rendue')
            ->assertDontSee('Perte d&#039;un citoyen', false)
            ->assertSee(route('authority.declarations.show', $lost), false);
    });

    test('recherche par numéro, quelle que soit la saisie ; jamais pour le public', function () {
        Declaration::factory()->found()->idDocument(IdDocumentType::Cnib)->for($this->authority)->create(['identifier' => 'B123456789', 'is_official' => true]);
        Declaration::factory()->found()->phone()->for($this->authority)->create(['identifier' => '490154203237518', 'title' => 'Autre objet', 'is_official' => true]);

        $this->actingAs($this->authority)->get('/autorite/parcourir?q='.urlencode('b 1234-56789'))
            ->assertSee('data-total="1"', false)
            ->assertSee('B123456789')
            ->assertDontSee('Autre objet');

        auth()->logout();
        $this->get('/parcourir?q=B123456789')->assertSee('data-total="0"', false);
    });

    test("le lien du menu s'appelle « Tous mes signalements » et reste réservé à l'autorité", function () {
        $html = $this->actingAs($this->authority)->get('/autorite/parcourir')->getContent();
        expect($html)->toMatch('/data-menu="browse"\s+aria-current="page"/');

        $this->actingAs($this->owner)->get('/autorite/parcourir')->assertForbidden();
    });

    test('filtres et pagination en français', function () {
        Declaration::factory()->count(27)->found()->phone()->for($this->authority)->create(['is_official' => true]);

        $this->actingAs($this->authority)->get('/autorite/parcourir?type=found')
            ->assertSee('Page 1 sur 2')
            ->assertSee('Saisis / trouvés')
            ->assertSee('type=found&amp;page=2', false);
    });
});

describe('vérification', function () {
    test("l'autorité voit la déclaration et son déclarant, dans son espace et sur le site", function () {
        Declaration::factory()->lost()->phone()->for($this->owner)->create(['identifier' => '356938035643809', 'city' => 'Koudougou']);
        $url = '?category=phone&identifier=356938035643809';

        foreach (['/autorite'.$url, '/verifier'.$url] as $page) {
            $this->actingAs($this->authority)->get($page)->assertOk()
                ->assertSee('data-verification-details', false)
                ->assertSee('Objet perdu / volé')
                ->assertSee('Koudougou')
                ->assertSee('Moussa Traoré')
                ->assertSee('+22670998877');
        }
    });

    test('un citoyen voit seulement le nom ; un visiteur, rien du déclarant', function () {
        Declaration::factory()->lost()->phone()->for($this->owner)->create(['identifier' => '356938035643809']);
        $url = '?category=phone&identifier=356938035643809';

        $this->actingAs(User::factory()->create())->get('/citoyen'.$url)
            ->assertSee('data-verification="flagged"', false)
            ->assertDontSee('data-verification-details', false)
            ->assertSee('Moussa Traoré')
            ->assertDontSee('+22670998877');
        auth()->logout();
        $this->get('/verifier'.$url)->assertDontSee('data-verification-details', false)->assertDontSee('Moussa');
    });
});
