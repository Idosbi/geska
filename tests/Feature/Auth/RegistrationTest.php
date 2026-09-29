<?php

use App\Enums\Role;
use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'first_name' => 'Awa',
        'last_name' => 'Ouédraogo',
        'city' => 'Ouagadougou',
        'phone' => '+22670000001',
        'phone_is_whatsapp' => '1',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    // Toujours un citoyen : le rôle n'est jamais fourni par le formulaire
    $user = User::where('email', 'test@example.com')->first();
    expect($user->role)->toBe(Role::Citizen)
        ->and($user->name)->toBe('Awa Ouédraogo')
        ->and($user->phone_is_whatsapp)->toBeTrue();
});

test('the role cannot be chosen at registration', function () {
    $this->post('/register', [
        'first_name' => 'Faux',
        'last_name' => 'Admin',
        'city' => 'Ouagadougou',
        'phone' => '+22670000002',
        'email' => 'faux@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ]);

    expect(User::where('email', 'faux@example.com')->first()->role)->toBe(Role::Citizen);
});

test('the city must be one of the Burkina Faso regional capitals', function () {
    $this->post('/register', [
        'first_name' => 'Awa',
        'last_name' => 'Ouédraogo',
        'city' => 'Paris',
        'phone' => '+22670000003',
        'email' => 'paris@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('city');

    $this->assertGuest();
});
