<?php

use App\Enums\DeclarationStatus;
use App\Models\Declaration;
use App\Models\User;

/*
| Page détails d'un objet : docs/regles-et-parcours.md, section 12.
*/

beforeEach(function () {
    $this->citizen = User::factory()->create();
});

test("seul l'auteur voit la page détails de sa déclaration", function () {
    $others = Declaration::factory()->lost()->create();

    $this->actingAs($this->citizen)->get(route('citizen.declarations.show', $others))->assertForbidden();
});

test('le menu actif et le lien de retour suivent la liste de l\'objet', function (string $factory, ?DeclarationStatus $status, string $list, string $title) {
    $declaration = Declaration::factory()->{$factory}()->for($this->citizen)->create();
    if ($status) {
        $declaration->forceFill(['status' => $status])->save();
    }

    $html = $this->actingAs($this->citizen)->get(route('citizen.declarations.show', $declaration))->assertOk()
        ->assertSee(route('citizen.'.$list).'"', false)
        ->assertSee($title)
        ->getContent();

    expect($html)->toMatch('/data-menu="'.$list.'"\s+aria-current="page"/');
})->with([
    ['lost', null, 'lost', 'Objets perdus'],
    ['mine', null, 'mine', "C'est à moi"],
    ['found', null, 'found', 'Objets trouvés'],
    ['found', DeclarationStatus::Returned, 'returned', 'Objets restitués'],
]);

test('les listes restent légères : ni historique ni actions sur les cartes', function () {
    Declaration::factory()->count(3)->lost()->for($this->citizen)->create();

    $this->actingAs($this->citizen)->get('/citoyen/objets-perdus')
        ->assertDontSee('data-history', false)
        ->assertDontSee('data-actions', false)
        ->assertDontSee('name="_method" value="DELETE"', false);
});

test('une perte liée à une fiche renvoie vers la fiche C\'est à moi', function () {
    $record = Declaration::factory()->mine()->for($this->citizen)->create();
    $loss = Declaration::factory()->lost()->for($this->citizen)->create();
    $loss->mineDeclaration()->associate($record)->save();

    $this->actingAs($this->citizen)->get(route('citizen.declarations.show', $loss))
        ->assertSee("Voir la fiche C'est à moi", false)
        ->assertSee(route('citizen.declarations.show', $record), false);
});
