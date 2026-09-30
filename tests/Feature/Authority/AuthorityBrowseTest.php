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

describe('Parcourir', function () {
    test("l'autorité voit le numéro et les coordonnées du déclarant", function () {
        Declaration::factory()->lost()->phone()->for($this->owner)->create(['identifier' => '356938035643809', 'title' => 'Tecno Spark 10']);

        $this->actingAs($this->authority)->get('/autorite/parcourir')->assertOk()
            ->assertSee('Tecno Spark 10')
            ->assertSee('356938035643809')
            ->assertSee('Moussa Traoré')
            ->assertSee('+22670998877')
            ->assertSee('moussa@example.com');
    });

    test('mêmes objets visibles que la page publique', function () {
        Declaration::factory()->lost()->for($this->owner)->create(['title' => 'Perte recherchée']);
        Declaration::factory()->mine()->for($this->owner)->create(['title' => 'Fiche privée']);
        Declaration::factory()->found()->create(['title' => 'Déjà restitué', 'status' => DeclarationStatus::Returned]);

        $this->actingAs($this->authority)->get('/autorite/parcourir')
            ->assertSee('Perte recherchée')
            ->assertDontSee('Fiche privée')
            ->assertDontSee('Déjà restitué');
    });

    test('recherche par numéro, quelle que soit la saisie ; jamais pour le public', function () {
        Declaration::factory()->lost()->idDocument(IdDocumentType::Cnib)->for($this->owner)->create(['identifier' => 'B123456789']);
        Declaration::factory()->lost()->phone()->for($this->owner)->create(['identifier' => '490154203237518', 'title' => 'Autre objet']);

        $this->actingAs($this->authority)->get('/autorite/parcourir?q='.urlencode('b 1234-56789'))
            ->assertSee('data-total="1"', false)
            ->assertSee('B123456789')
            ->assertDontSee('Autre objet');

        auth()->logout();
        $this->get('/parcourir?q=B123456789')->assertSee('data-total="0"', false);
    });

    test('ses propres signalements mènent à leur page détails', function () {
        $own = Declaration::factory()->found()->for($this->authority)->create(['is_official' => true]);

        $this->actingAs($this->authority)->get('/autorite/parcourir')
            ->assertSee(route('authority.declarations.show', $own), false)
            ->assertSee('Votre signalement');
    });

    test('le lien Parcourir est actif dans le menu, et réservé à l\'autorité', function () {
        $html = $this->actingAs($this->authority)->get('/autorite/parcourir')->getContent();
        expect($html)->toMatch('/data-menu="browse"\s+aria-current="page"/');

        $this->actingAs($this->owner)->get('/autorite/parcourir')->assertForbidden();
    });

    test('filtres et pagination en français', function () {
        Declaration::factory()->count(27)->found()->phone()->create();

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

    test('un citoyen ou un visiteur ne voit jamais ces détails', function () {
        Declaration::factory()->lost()->phone()->for($this->owner)->create(['identifier' => '356938035643809']);
        $url = '?category=phone&identifier=356938035643809';

        $this->actingAs(User::factory()->create())->get('/citoyen'.$url)
            ->assertSee('data-verification="flagged"', false)
            ->assertDontSee('data-verification-details', false)
            ->assertDontSee('Moussa');
        auth()->logout();
        $this->get('/verifier'.$url)->assertDontSee('data-verification-details', false)->assertDontSee('Moussa');
    });
});
