<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Paramètres de l'autorité et identité du service gérée par l'admin
| (docs/regles-et-parcours.md, sections 14 et 15).
*/

beforeEach(function () {
    $this->authority = User::factory()->authority()->create([
        'authority_name' => 'Commissariat central de Ouagadougou',
        'authority_code' => 'police-ouaga-centre',
        'city' => 'Ouagadougou',
        'email' => 'commissariat@police.bf',
    ]);
});

test('Gérer mon compte : identité du service en lecture seule, avec lien vers l\'équipe', function () {
    $this->actingAs($this->authority)->get('/autorite/compte')->assertOk()
        ->assertSee('data-service', false)
        ->assertSee('Commissariat central de Ouagadougou')
        ->assertSee('police-ouaga-centre')
        ->assertSee('Changer le logo')
        ->assertSee('Téléphone du service')
        ->assertSee(route('authority.help'), false)
        ->assertDontSee('name="authority_name"', false)
        ->assertDontSee('name="authority_code"', false);
});

test('le service ne peut pas changer son nom ni son code, même en forçant la requête', function () {
    $this->actingAs($this->authority)->patch('/autorite/compte/email', [
        'email' => 'commissariat@police.bf', 'current_password' => 'password',
        'authority_name' => 'Gendarmerie nationale', 'authority_code' => 'gendarmerie',
    ]);

    expect($this->authority->fresh()->authority_name)->toBe('Commissariat central de Ouagadougou')
        ->and($this->authority->fresh()->authority_code)->toBe('police-ouaga-centre');
});

test('logo du service : remplace l\'ancien, supprimé du disque', function () {
    Storage::fake('public');

    $this->actingAs($this->authority)->post('/autorite/compte/logo', ['logo' => UploadedFile::fake()->image('logo.png')])
        ->assertSessionHas('status', 'Logo du service mis à jour.');
    $first = $this->authority->fresh()->avatar_path;
    Storage::disk('public')->assertExists($first);

    $this->actingAs($this->authority)->post('/autorite/compte/logo', ['logo' => UploadedFile::fake()->image('nouveau.png')]);
    Storage::disk('public')->assertMissing($first);

    $this->actingAs($this->authority)->post('/autorite/compte/logo', ['logo' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')])
        ->assertSessionHasErrorsIn('updateLogo', 'logo');
    $this->actingAs(User::factory()->create())->post('/autorite/compte/logo')->assertForbidden();
});

test('téléphone du service facultatif, et jamais utilisable pour se connecter', function () {
    $this->actingAs($this->authority)->patch('/autorite/compte/telephone', ['phone' => '', 'phone_is_whatsapp' => '1'])
        ->assertSessionHasNoErrors();
    expect($this->authority->fresh()->phone)->toBeNull()->and($this->authority->fresh()->phone_is_whatsapp)->toBeFalse();

    $this->actingAs($this->authority)->patch('/autorite/compte/telephone', ['phone' => '25 30 60 60', 'phone_is_whatsapp' => '0'])
        ->assertSessionHasNoErrors();
    expect($this->authority->fresh()->phone)->toBe('+22625306060');

    auth()->logout();
    $this->post('/connexion', ['login' => '25306060', 'password' => 'password'])->assertSessionHasErrors('login');
    $this->assertGuest();
    $this->post('/connexion', ['login' => 'commissariat@police.bf', 'password' => 'password'])->assertRedirect(route('authority.home'));
});

test('le téléphone reste obligatoire pour un citoyen', function () {
    $this->actingAs(User::factory()->create())->patch('/citoyen/compte/telephone', ['phone' => ''])
        ->assertSessionHasErrorsIn('updatePhone', 'phone');
});

describe("modification par l'admin", function () {
    beforeEach(function () {
        $this->admin = User::factory()->admin()->create();
    });

    test("l'admin corrige le nom, le code et la ville", function () {
        $this->actingAs($this->admin)->get('/admin/autorites')->assertSee('data-edit-authority="'.$this->authority->id.'"', false);

        $this->actingAs($this->admin)->patch(route('admin.authorities.update', $this->authority), [
            'authority_name' => 'Commissariat de Bobo-Dioulasso', 'authority_code' => 'police-bobo', 'city' => 'Bobo-Dioulasso',
        ])->assertSessionHasNoErrors();

        $fresh = $this->authority->fresh();
        expect($fresh->authority_name)->toBe('Commissariat de Bobo-Dioulasso')
            ->and($fresh->authority_code)->toBe('police-bobo')
            ->and($fresh->city)->toBe('Bobo-Dioulasso')
            ->and($fresh->email)->toBe('commissariat@police.bf');
    });

    test('code unique et au bon format ; seulement pour un compte autorité', function () {
        User::factory()->authority()->create(['authority_code' => 'deja-pris']);

        $this->actingAs($this->admin)->patch(route('admin.authorities.update', $this->authority), [
            'authority_name' => 'X', 'authority_code' => 'deja-pris', 'city' => 'Ouagadougou',
        ])->assertSessionHasErrorsIn('authorityEdit', 'authority_code');
        $this->actingAs($this->admin)->patch(route('admin.authorities.update', $this->authority), [
            'authority_name' => 'X', 'authority_code' => 'Code Invalide', 'city' => 'Paris',
        ])->assertSessionHasErrorsIn('authorityEdit', ['authority_code', 'city']);

        $this->actingAs($this->admin)->patch(route('admin.authorities.update', User::factory()->create()), [
            'authority_name' => 'X', 'authority_code' => 'x', 'city' => 'Ouagadougou',
        ])->assertNotFound();
    });
});
