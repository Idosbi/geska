<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/*
| Admin : mon compte — email et mot de passe (docs/regles-et-parcours.md, section 14).
*/

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['email' => 'admin@geska.test']);
});

test('la page Mon compte : email et mot de passe, sans téléphone ni notifications', function () {
    $html = $this->actingAs($this->admin)->get('/admin/compte')->assertOk()
        ->assertSee('Adresse email')
        ->assertSee('Mot de passe')
        ->assertSee(route('admin.account.email'), false)
        ->assertDontSee('name="phone"', false)
        ->assertDontSee('name="notify_channel"', false)
        ->getContent();

    expect($html)->toMatch('/data-menu="account"\s+aria-current="page"/');
});

test("changer l'email : mot de passe actuel exigé", function () {
    $this->actingAs($this->admin)->patch('/admin/compte/email', ['email' => 'equipe@geska.bf', 'current_password' => 'mauvais'])
        ->assertSessionHasErrorsIn('updateEmail', 'current_password');
    expect($this->admin->fresh()->email)->toBe('admin@geska.test');

    $this->actingAs($this->admin)->from('/admin/compte')
        ->patch('/admin/compte/email', ['email' => 'equipe@geska.bf', 'current_password' => 'password'])
        ->assertRedirect('/admin/compte')
        ->assertSessionHas('status', 'Adresse email mise à jour.');
    expect($this->admin->fresh()->email)->toBe('equipe@geska.bf');
});

test('changer le mot de passe', function () {
    $this->actingAs($this->admin)->from('/admin/compte')->put(route('password.update'), [
        'current_password' => 'password', 'password' => 'nouveau-mdp-2026', 'password_confirmation' => 'nouveau-mdp-2026',
    ])->assertSessionHasNoErrors()->assertRedirect('/admin/compte');

    expect(Hash::check('nouveau-mdp-2026', $this->admin->fresh()->password))->toBeTrue();
});

test("réservé à l'admin", function () {
    $this->actingAs(User::factory()->create())->get('/admin/compte')->assertForbidden();
});

test("Gérer mon compte du citoyen utilise les mêmes blocs", function () {
    $this->actingAs(User::factory()->create())->get('/citoyen/compte')->assertOk()
        ->assertSee(route('citizen.account.email'), false)
        ->assertSee(route('password.update'), false)
        ->assertSee('name="phone"', false);
});
