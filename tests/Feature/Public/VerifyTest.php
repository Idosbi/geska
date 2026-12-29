<?php

use App\Enums\IdDocumentType;
use App\Models\Declaration;
use App\Models\User;

/*
| Vérifier un numéro, ouvert à tous : docs/regles-et-parcours.md, sections 8 et 9.
*/

function verifyUrl(string $identifier, string $category = 'phone'): string
{
    return route('verify', ['category' => $category, 'identifier' => $identifier]);
}

test('la page Vérifier est ouverte à tous ; on y accède par le pied de page, pas par la barre du haut', function () {
    $this->get('/verifier')->assertOk()
        ->assertSee('Vérifier un numéro')
        ->assertDontSee('data-verification', false)
        ->assertDontSee('data-nav="verify"', false)
        ->assertSee('href="'.route('verify').'"', false);
});

test('objet déclaré perdu : non recommandé, sans rien révéler du déclarant', function () {
    $owner = User::factory()->create(['first_name' => 'Moussa', 'phone' => '+22670998877']);
    Declaration::factory()->lost()->phone()->for($owner)->create(['identifier' => '356938035643809', 'title' => 'Tecno Spark']);

    $this->get(verifyUrl('3569 3803 5643 809'))->assertOk()
        ->assertSee('data-verification="flagged"', false)
        ->assertSee('Objet non recommandé')
        ->assertDontSee('Moussa')
        ->assertDontSee('+22670998877');
});

test("fiche C'est à moi d'un autre : non recommandé ; numéro inconnu : objet inconnu", function () {
    Declaration::factory()->mine()->phone()->create(['identifier' => '490154203237518']);

    $this->get(verifyUrl('490154203237518'))->assertSee('data-verification="owned_by_other"', false);
    $this->get(verifyUrl('356938035643809'))->assertSee('data-verification="unknown"', false)->assertSee('Objet inconnu');
});

test('un fragment de numéro ne suffit jamais', function () {
    Declaration::factory()->lost()->phone()->create(['identifier' => '356938035643809']);

    $this->get(verifyUrl('35693803564380'))->assertSee('data-verification="unknown"', false);
    $this->get(verifyUrl('356938'))->assertSee('ne doit contenir que des chiffres')->assertDontSee('data-verification', false);
});

test("pièce d'identité : seulement « déclarée » ou « inconnue »", function () {
    Declaration::factory()->found()->idDocument(IdDocumentType::Cnib)->create(['identifier' => 'B123456789']);

    $this->get(verifyUrl('b 1234 56789', 'id_document'))->assertSee('Pièce déclarée trouvée');
    $this->get(verifyUrl('B987654321', 'id_document'))->assertSee('Pièce inconnue');
});

test('au-delà de 20 vérifications par minute, la page refuse', function () {
    foreach (range(1, 20) as $i) {
        $this->get(verifyUrl('356938035643809'))->assertOk();
    }

    $this->get(verifyUrl('356938035643809'))->assertStatus(429);
});

test("la vue d'ensemble (citoyen, autorité) partage la limite de /verifier ; l'afficher sans numéro ne compte pas", function (string $role, string $home) {
    $user = $role === 'authority' ? User::factory()->authority()->create() : User::factory()->create();
    $this->actingAs($user);
    $check = ['category' => 'phone', 'identifier' => '356938035643809'];

    foreach (range(1, 25) as $i) {
        $this->get(route($home))->assertOk();
    }
    foreach (range(1, 10) as $i) {
        $this->get(route($home, $check))->assertOk();
        $this->get(route('verify', $check))->assertOk();
    }

    $this->get(route($home, $check))->assertStatus(429);
    $this->get(route('verify', $check))->assertStatus(429);
    $this->get(route($home))->assertOk(); // son espace reste accessible
})->with([['citizen', 'citizen.home'], ['authority', 'authority.home']]);
