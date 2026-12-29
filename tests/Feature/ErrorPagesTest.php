<?php

use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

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

test("espace d'un autre rôle, objet d'un autre compte : même page qu'une adresse inconnue, jamais « accès refusé »", function (Closure $url) {
    $unknown = $this->actingAs(User::factory()->create())->get('/cette-page-n-existe-pas')->assertNotFound();
    $hidden = $this->get($url())->assertNotFound()
        ->assertSee('data-error="404"', false)
        ->assertSee('Page introuvable');

    // Rien ne distingue la page qui existe de celle qui n'existe pas
    $card = fn ($response) => Str::between($response->getContent(), '<section class="py-16', '</section>');
    expect($card($hidden))->toBe($card($unknown));
})->with([
    'espace admin' => [fn () => '/admin'],
    'espace autorité' => [fn () => '/autorite'],
    "objet d'un autre" => [fn () => route('citizen.declarations.show', Declaration::factory()->lost()->create())],
    'objet inexistant' => [fn () => '/citoyen/objets/999999'],
]);

test('403 : action refusée sur son propre objet', function () {
    $citizen = User::factory()->create();
    $declaration = Declaration::factory()->lost()->for($citizen)->create();
    $declaration->forceFill(['status' => App\Enums\DeclarationStatus::Returned])->save();

    $this->actingAs($citizen)->delete(route('citizen.declarations.destroy', $declaration))->assertForbidden()
        ->assertSee('data-error="403"', false)
        ->assertSee('Action non autorisée');
});

test('403 : lien de conversation sans signature valide', function () {
    $message = ContactMessage::factory()->for(Declaration::factory()->lost())->create();

    $this->get('/conversation/'.$message->id)->assertForbidden()
        ->assertSee('Lien non valide')
        ->assertSee('dernier email reçu de GesKa');
});

test('429 : limite de vérifications atteinte, avec le délai avant de réessayer', function () {
    $check = '/verifier?category=phone&identifier=356938035643809';
    foreach (range(1, 20) as $attempt) {
        $this->get($check)->assertOk();
    }

    $html = $this->get($check)->assertTooManyRequests()
        ->assertSee('data-error="429"', false)
        ->assertSee('Trop de tentatives')
        ->getContent();

    // Délai restant de la fenêtre d'une minute : « dans 42 secondes » ou « dans 1 minute » selon l'instant
    expect($html)->toMatch('/<strong data-wait>dans \d+ (secondes?|minute)<\/strong>/');
});

test('413, 419, 500 et 503 : pages au style du site, sans détail technique', function (int $status, string $title) {
    Route::middleware('web')->get('/_erreur/{status}', fn (int $status) => abort($status));

    $this->get('/_erreur/'.$status)->assertStatus($status)
        ->assertSee('data-error="'.$status.'"', false)
        ->assertSee($title)
        ->assertDontSee('Whoops')
        ->assertDontSee('Server Error');
})->with([
    [413, 'Photo trop lourde'],
    [419, 'Votre session a expiré'],
    [500, 'Un problème est survenu'],
    [503, 'GesKa est en maintenance'],
]);
