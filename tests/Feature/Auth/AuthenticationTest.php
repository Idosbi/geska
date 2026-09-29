<?php

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;

/*
| Connexion : docs/regles-et-parcours.md, sections 2 et 11.
*/

test("l'écran de connexion s'affiche", function () {
    $this->get('/connexion')->assertOk()->assertSee('Email ou numéro de téléphone');
});

test('connexion par email', function () {
    $user = User::factory()->create(['email' => 'awa@example.com']);

    $this->post('/connexion', ['login' => 'AWA@example.com', 'password' => 'password'])
        ->assertRedirect(route('citizen.home', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('connexion par numéro, quelle que soit la façon de le saisir', function (string $saisie) {
    $user = User::factory()->create(['phone' => '+22670000001']);

    $this->post('/connexion', ['login' => $saisie, 'password' => 'password']);

    $this->assertAuthenticatedAs($user);
})->with(['+22670000001', '70 00 00 01', '0022670000001', '70-00-00-01']);

test('chaque rôle arrive dans son espace', function (string $state, string $route) {
    $user = User::factory()->{$state}()->create();

    $this->post('/connexion', ['login' => $user->email, 'password' => 'password'])
        ->assertRedirect(route($route, absolute: false));
})->with([
    ['unverified', 'citizen.home'],   // citoyen (état neutre de la factory)
    ['authority', 'authority.home'],
    ['admin', 'admin.home'],
]);

test('mauvais mot de passe : même message que pour un compte inexistant', function () {
    User::factory()->create(['email' => 'awa@example.com']);

    $wrongPassword = $this->post('/connexion', ['login' => 'awa@example.com', 'password' => 'faux'])
        ->assertSessionHasErrors('login')->getSession()->get('errors')->first('login');
    $unknownAccount = $this->post('/connexion', ['login' => 'inconnu@example.com', 'password' => 'faux'])
        ->assertSessionHasErrors('login')->getSession()->get('errors')->first('login');

    expect($wrongPassword)->toBe('Identifiant ou mot de passe incorrect.')
        ->and($unknownAccount)->toBe($wrongPassword);
    $this->assertGuest();
});

test('blocage de 30 secondes après 5 échecs', function () {
    $this->freezeTime(); // le temps restant affiché ne doit pas dépendre de la durée du test
    $user = User::factory()->create(['email' => 'awa@example.com']);

    foreach (range(1, LoginRequest::MAX_ATTEMPTS) as $i) {
        $this->post('/connexion', ['login' => 'awa@example.com', 'password' => 'faux']);
    }

    // Même le bon mot de passe est refusé pendant le blocage
    $this->post('/connexion', ['login' => 'awa@example.com', 'password' => 'password'])
        ->assertSessionHasErrors(['login' => 'Trop de tentatives de connexion. Veuillez réessayer dans 30 secondes.']);
    $this->assertGuest();

    // Après 30 secondes, on peut à nouveau se connecter
    $this->travel(31)->seconds();
    $this->post('/connexion', ['login' => 'awa@example.com', 'password' => 'password']);
    $this->assertAuthenticatedAs($user);
});

test('déconnexion', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/deconnexion')->assertRedirect('/');

    $this->assertGuest();
});

test('un utilisateur connecté qui revient sur /connexion est renvoyé vers son espace', function () {
    $this->actingAs(User::factory()->authority()->create())
        ->get('/connexion')
        ->assertRedirect(route('authority.home'));
});
