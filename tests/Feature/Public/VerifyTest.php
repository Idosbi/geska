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

test('la page Vérifier est ouverte à tous et marquée active dans la navbar', function () {
    $response = $this->get('/verifier')->assertOk()
        ->assertSee('Vérifier un numéro')
        ->assertDontSee('data-verification', false);

    expect($response->getContent())->toMatch('/data-nav="verify"\s+aria-current="page"/');
});

test('objet déclaré perdu : non recommandé, sans rien révéler du déclarant', function () {
    $owner = User::factory()->create(['first_name' => 'Moussa', 'phone' => '+22670998877']);
    Declaration::factory()->lost()->phone()->for($owner)->create(['identifier' => '356938035643809', 'title' => 'Tecno Spark']);

    $this->get(verifyUrl('3569 3803 5643 809'))->assertOk()
        ->assertSee('data-verification="flagged"', false)
        ->assertSee('Objet non recommandé')
        ->assertDontSee('Moussa')
        ->assertDontSee('+22670998877')
        ->assertDontSee('Tecno Spark');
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

    $this->get(verifyUrl('b 1234 56789', 'id_document'))->assertSee('Pièce déclarée sur GesKa');
    $this->get(verifyUrl('B987654321', 'id_document'))->assertSee('Pièce inconnue');
});

test('au-delà de 20 vérifications par minute, la page refuse', function () {
    foreach (range(1, 20) as $i) {
        $this->get(verifyUrl('356938035643809'))->assertOk();
    }

    $this->get(verifyUrl('356938035643809'))->assertStatus(429);
});
