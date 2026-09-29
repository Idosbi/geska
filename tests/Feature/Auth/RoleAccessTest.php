<?php

use App\Models\User;

/*
| Chaque espace est réservé à son rôle (docs/regles-et-parcours.md, section 2).
*/

test('un visiteur est invité à se connecter', function (string $url) {
    $this->get($url)->assertRedirect(route('login'));
})->with(['/citoyen', '/autorite', '/admin']);

test('chaque rôle accède à son espace', function (string $state, string $url) {
    $this->actingAs(User::factory()->{$state}()->create())->get($url)->assertOk();
})->with([
    ['unverified', '/citoyen'],
    ['authority', '/autorite'],
    ['admin', '/admin'],
]);

test("un rôle n'accède pas à l'espace d'un autre", function (string $state, string $url) {
    $this->actingAs(User::factory()->{$state}()->create())->get($url)->assertForbidden();
})->with([
    ['unverified', '/autorite'],
    ['unverified', '/admin'],
    ['authority', '/citoyen'],
    ['authority', '/admin'],
    ['admin', '/citoyen'],
]);

test('le lien "Mon espace" mène à l\'espace du rôle', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.home'));
});
