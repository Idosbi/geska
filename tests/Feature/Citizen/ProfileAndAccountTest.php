<?php

use App\Enums\NotifyChannel;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/*
| Mon profil, Paramètres et Gérer mon compte : docs/regles-et-parcours.md, sections 11 et 12.
*/

beforeEach(function () {
    $this->citizen = User::factory()->create([
        'first_name' => 'Awa', 'last_name' => 'Ouédraogo', 'city' => 'Ouagadougou',
        'email' => 'awa@example.com', 'phone' => '+22670000001', 'phone_is_whatsapp' => false,
        'notify_channel' => NotifyChannel::Email, 'created_at' => '2026-03-15',
    ]);
});

describe('Mon profil', function () {
    test('la carte affiche email, ville, téléphone et date d\'inscription', function () {
        $this->actingAs($this->citizen)->get('/citoyen/profil')->assertOk()
            ->assertSee('Awa Ouédraogo')->assertSee('awa@example.com')->assertSee('Ouagadougou')
            ->assertSee('+22670000001')->assertSee('mars 2026')
            ->assertSee('Changer la photo')->assertSee('Modifier mon profil');
    });

    test('modifier : nom, prénom et ville uniquement', function () {
        $this->actingAs($this->citizen)->patch('/citoyen/profil', [
            'first_name' => 'Aminata', 'last_name' => 'Kaboré', 'city' => 'Koudougou',
            'email' => 'pirate@example.com', 'phone' => '+22679999999',   // ignorés
        ])->assertRedirect(route('citizen.profile'))->assertSessionHas('status', 'Profil mis à jour.');

        $user = $this->citizen->fresh();
        expect($user->name)->toBe('Aminata Kaboré')
            ->and($user->city)->toBe('Koudougou')
            ->and($user->email)->toBe('awa@example.com')
            ->and($user->phone)->toBe('+22670000001');
    });

    test('ville hors liste refusée', function () {
        $this->actingAs($this->citizen)->patch('/citoyen/profil', ['first_name' => 'A', 'last_name' => 'B', 'city' => 'Paris'])
            ->assertSessionHasErrors('city');
    });

    test('changer la photo remplace l\'ancienne sur le disque', function () {
        Storage::fake('public');
        $this->actingAs($this->citizen)->post('/citoyen/profil/photo', ['avatar' => UploadedFile::fake()->image('a.jpg')]);
        $first = $this->citizen->fresh()->avatar_path;

        $this->actingAs($this->citizen)->post('/citoyen/profil/photo', ['avatar' => UploadedFile::fake()->image('b.png')])
            ->assertSessionHas('status', 'Photo de profil mise à jour.');

        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($this->citizen->fresh()->avatar_path);
    });

    test('photo : image de 2 Mo maximum', function () {
        $this->actingAs($this->citizen)->post('/citoyen/profil/photo', ['avatar' => UploadedFile::fake()->image('grosse.jpg')->size(3000)])
            ->assertSessionHasErrors('avatar');
    });
});

test('Paramètres : Gérer mon compte, Aide et support, Supprimer mon compte', function () {
    $response = $this->actingAs($this->citizen)->get('/citoyen/parametres')->assertOk()
        ->assertSee('Gérer mon compte')->assertSee('Aide et support')->assertSee('Supprimer mon compte');

    expect($response->getContent())->toMatch('/data-menu="settings"\s+aria-current="page"/');
});

describe('Gérer mon compte', function () {
    test('changer d\'email exige le mot de passe actuel', function () {
        $this->actingAs($this->citizen)->patch('/citoyen/compte/email', ['email' => 'nouveau@example.com', 'current_password' => 'faux'])
            ->assertSessionHasErrorsIn('updateEmail', 'current_password');

        $this->actingAs($this->citizen)->patch('/citoyen/compte/email', ['email' => 'nouveau@example.com', 'current_password' => 'password'])
            ->assertSessionHas('status', 'Adresse email mise à jour.');

        expect($this->citizen->fresh()->email)->toBe('nouveau@example.com');
    });

    test('un email déjà pris est refusé', function () {
        User::factory()->create(['email' => 'pris@example.com']);

        $this->actingAs($this->citizen)->patch('/citoyen/compte/email', ['email' => 'pris@example.com', 'current_password' => 'password'])
            ->assertSessionHasErrorsIn('updateEmail', ['email' => 'Un compte existe déjà avec cette adresse email.']);
    });

    test('téléphone : enregistré normalisé, unique', function () {
        User::factory()->create(['phone' => '+22670000099']);

        $this->actingAs($this->citizen)->patch('/citoyen/compte/telephone', ['phone' => '70 00 00 99', 'phone_is_whatsapp' => '1'])
            ->assertSessionHasErrorsIn('updatePhone', ['phone' => 'Un compte existe déjà avec ce numéro.']);

        $this->actingAs($this->citizen)->patch('/citoyen/compte/telephone', ['phone' => '70 11 22 33', 'phone_is_whatsapp' => '1'])
            ->assertSessionHas('status', 'Numéro de téléphone mis à jour.');

        expect($this->citizen->fresh()->phone)->toBe('+22670112233')
            ->and($this->citizen->fresh()->phone_is_whatsapp)->toBeTrue();
    });

    test('WhatsApp n\'est choisissable que si le numéro est déclaré WhatsApp', function () {
        $this->actingAs($this->citizen)->patch('/citoyen/compte/notifications', ['notify_channel' => 'whatsapp'])
            ->assertSessionHasErrorsIn('updateChannel', 'notify_channel');

        $this->citizen->update(['phone_is_whatsapp' => true]);
        $this->actingAs($this->citizen)->patch('/citoyen/compte/notifications', ['notify_channel' => 'whatsapp'])
            ->assertSessionHas('status', 'Moyen de notification enregistré.');

        expect($this->citizen->fresh()->notify_channel)->toBe(NotifyChannel::Whatsapp);
    });

    test('numéro retiré de WhatsApp : les notifications repassent par email', function () {
        $this->citizen->update(['phone_is_whatsapp' => true, 'notify_channel' => NotifyChannel::Whatsapp]);

        $this->actingAs($this->citizen)->patch('/citoyen/compte/telephone', ['phone' => '+22670000001', 'phone_is_whatsapp' => '0'])
            ->assertSessionHas('status', 'Numéro mis à jour — vos notifications passeront désormais par email.');

        expect($this->citizen->fresh()->notify_channel)->toBe(NotifyChannel::Email);
    });

    test('changer de mot de passe', function () {
        $this->actingAs($this->citizen)->from('/citoyen/compte')->put('/password', [
            'current_password' => 'password', 'password' => 'nouveau-mdp', 'password_confirmation' => 'nouveau-mdp',
        ])->assertRedirect('/citoyen/compte')->assertSessionHas('status', 'Mot de passe mis à jour.');

        expect(Hash::check('nouveau-mdp', $this->citizen->fresh()->password))->toBeTrue();
    });

    test('la page affiche les quatre blocs', function () {
        $this->actingAs($this->citizen)->get('/citoyen/compte')->assertOk()
            ->assertSee('Adresse email')->assertSee('Numéro de téléphone')
            ->assertSee('Recevoir mes notifications par')->assertSee('Mot de passe')
            ->assertSee('Déclarez un numéro WhatsApp ci-dessus');
    });
});

test("l'ancien profil Breeze n'existe plus", function () {
    $this->actingAs($this->citizen)->get('/profile')->assertNotFound();
});
