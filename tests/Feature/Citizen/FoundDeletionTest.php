<?php

use App\Enums\DeclarationStatus;
use App\Models\Declaration;
use App\Models\User;

/*
| Supprimer un objet trouvé : raison obligatoire, gardée pour l'équipe dans sa
| corbeille (docs/regles-et-parcours.md, sections 4 et 14).
*/

beforeEach(function () {
    $this->citizen = User::factory()->create();
    $this->found = Declaration::factory()->found()->phone()->for($this->citizen)->create(['title' => 'Samsung trouvé']);
});

function deleteFound(array $data = [])
{
    return test()->actingAs(test()->citizen)->from(route('citizen.declarations.show', test()->found))
        ->delete(route('citizen.declarations.destroy', test()->found), $data);
}

test('la page détails ouvre une fenêtre qui demande la raison', function () {
    $this->actingAs($this->citizen)->get(route('citizen.declarations.show', $this->found))
        ->assertSee('data-delete-found', false)
        ->assertSee('Pourquoi supprimer cet objet ?')
        ->assertSee("Je l'ai rendu directement à son propriétaire")
        ->assertSee('value="other"', false);
});

test('sans raison, rien n\'est supprimé et la fenêtre se rouvre', function () {
    deleteFound()->assertSessionHasErrorsIn('deleteFound', ['reason' => 'Indiquez pourquoi vous supprimez cet objet.']);

    expect($this->found->fresh()->trashed())->toBeFalse();
    $this->actingAs($this->citizen)->followingRedirects()->delete(route('citizen.declarations.destroy', $this->found))
        ->assertSee('deleteOpen: true', false);
});

test('« Autre raison » demande une précision', function () {
    deleteFound(['reason' => 'other'])->assertSessionHasErrorsIn('deleteFound', ['details' => 'Précisez la raison.']);

    expect($this->found->fresh()->trashed())->toBeFalse();
});

test('avec une raison : retiré du site, gardé pour l\'équipe avec la raison', function () {
    deleteFound(['reason' => 'returned', 'details' => 'Rendu au marché de Rood Woko'])
        ->assertRedirect(route('citizen.found'))
        ->assertSessionHas('status', "Déclaration supprimée. Merci d'avoir indiqué la raison.");

    $declaration = Declaration::withTrashed()->find($this->found->id);
    expect($declaration->trashed())->toBeTrue()
        ->and($declaration->deletion_reason)->toBe("Supprimé par le déclarant : Je l'ai rendu directement à son propriétaire — Rendu au marché de Rood Woko");

    // Plus visible pour le déclarant ; visible dans la corbeille de l'admin
    $this->actingAs($this->citizen)->get('/citoyen/objets-trouves')->assertDontSee('Samsung trouvé');
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.trash'))
        ->assertSee('Samsung trouvé')
        ->assertSee("Supprimé par le déclarant : Je l'ai rendu directement à son propriétaire");
});

test('raison libre', function () {
    deleteFound(['reason' => 'other', 'details' => 'Le propriétaire est passé le chercher chez moi.'])->assertSessionHasNoErrors();

    expect(Declaration::withTrashed()->find($this->found->id)->deletion_reason)
        ->toBe('Supprimé par le déclarant : Le propriétaire est passé le chercher chez moi.');
});

test('une raison inventée est refusée', function () {
    deleteFound(['reason' => 'pirate'])->assertSessionHasErrorsIn('deleteFound', 'reason');
});

test('une autorité ne se voit pas proposer « remis à la police »', function () {
    $authority = User::factory()->authority()->create();
    $seized = Declaration::factory()->found()->idDocument()->for($authority)->create(['is_official' => true]);

    $this->actingAs($authority)->get(route('authority.declarations.show', $seized))
        ->assertSee('data-delete-found', false)
        ->assertDontSee('value="authority"', false);
    $this->actingAs($authority)->delete(route('authority.declarations.destroy', $seized), ['reason' => 'authority'])
        ->assertSessionHasErrorsIn('deleteFound', 'reason');
});

test('une perte se supprime toujours sans raison, définitivement', function () {
    $loss = Declaration::factory()->lost()->for($this->citizen)->create();

    $this->actingAs($this->citizen)->delete(route('citizen.declarations.destroy', $loss))->assertSessionHasNoErrors();

    expect(Declaration::withTrashed()->find($loss->id))->toBeNull();
});

test('pendant une restitution, toujours impossible', function () {
    $this->found->forceFill(['status' => DeclarationStatus::InProgress])->save();

    deleteFound(['reason' => 'returned'])->assertForbidden();
    expect($this->found->fresh()->trashed())->toBeFalse();
});
