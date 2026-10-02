<?php

use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
| Pages d'erreur au style du site (resources/views/errors) : docs/regles-et-parcours.md, section 13.
*/

test('404 : adresse inconnue, avec de quoi repartir', function () {
    $this->get('/cette-page-n-existe-pas')->assertNotFound()
        ->assertSee('data-error="404"', false)
        ->assertSee('Page introuvable')
        ->assertSee(route('home'), false)
        ->assertSee(route('verify'), false);
});

test('404 : un utilisateur connecté est reconnu et renvoyé vers son espace', function () {
    $this->actingAs(User::factory()->create())->get('/cette-page-n-existe-pas')->assertNotFound()
        ->assertSee('Mon espace')
        ->assertDontSee('Se connecter');
});

test("404 : déclaration qui n'existe plus", function () {
    $this->actingAs(User::factory()->create())->get('/citoyen/objets/999999')->assertNotFound()
        ->assertSee('Page introuvable');
});

test("403 : espace d'un autre rôle, ou objet d'un autre compte", function () {
    $citizen = User::factory()->create();

    $this->actingAs($citizen)->get('/admin')->assertForbidden()
        ->assertSee('data-error="403"', false)
        ->assertSee('Accès refusé');
    $this->actingAs($citizen)->get(route('citizen.declarations.show', Declaration::factory()->lost()->create()))->assertForbidden()
        ->assertSee('Accès refusé');
});

test('403 : lien de conversation sans signature valide', function () {
    $message = ContactMessage::factory()->for(Declaration::factory()->lost())->create();

    $this->get('/conversation/'.$message->id)->assertForbidden()
        ->assertSee('Lien non valide')
        ->assertSee('dernier email reçu de GesKa');
});

test('429 : limite de vérifications atteinte, avec le délai avant de réessayer', function () {
    foreach (range(1, 20) as $attempt) {
        $this->get('/verifier')->assertOk();
    }

    $this->get('/verifier')->assertTooManyRequests()
        ->assertSee('data-error="429"', false)
        ->assertSee('Trop de tentatives')
        ->assertSee('data-wait', false)
        ->assertSee('seconde');
});

test('419, 500 et 503 : pages au style du site, sans détail technique', function (int $status, string $title) {
    Route::middleware('web')->get('/_erreur/{status}', fn (int $status) => abort($status));

    $this->get('/_erreur/'.$status)->assertStatus($status)
        ->assertSee('data-error="'.$status.'"', false)
        ->assertSee($title)
        ->assertDontSee('Whoops')
        ->assertDontSee('Server Error');
})->with([
    [419, 'Votre session a expiré'],
    [500, 'Un problème est survenu'],
    [503, 'GesKa est en maintenance'],
]);
