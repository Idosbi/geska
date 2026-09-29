<?php

use App\Models\User;
use App\Notifications\PasswordResetCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/*
| Mot de passe oublié par code à 6 chiffres valable 15 minutes
| (docs/regles-et-parcours.md, section 11).
*/

/** Demande un code pour cet email et renvoie le code reçu par "email" */
function requestResetCode(string $email): ?string
{
    test()->post('/mot-de-passe-oublie', ['email' => $email]);

    $code = null;
    Notification::assertSentTo(User::where('email', $email)->first(), PasswordResetCode::class,
        function (PasswordResetCode $notification) use (&$code) {
            $code = $notification->code;

            return true;
        });

    return $code;
}

beforeEach(function () {
    Notification::fake();
    $this->user = User::factory()->create(['email' => 'awa@example.com']);
});

test("les écrans s'affichent", function () {
    $this->get('/mot-de-passe-oublie')->assertOk();
    $this->get('/reinitialiser-mot-de-passe?email=awa@example.com')->assertOk()->assertSee('awa@example.com');
});

test('un code à 6 chiffres est envoyé, et stocké haché', function () {
    $code = requestResetCode('awa@example.com');

    expect($code)->toMatch('/^\d{6}$/');
    $stored = DB::table('password_reset_tokens')->where('email', 'awa@example.com')->value('token');
    expect($stored)->not->toBe($code);
});

test('même réponse que le compte existe ou non', function () {
    $known = $this->post('/mot-de-passe-oublie', ['email' => 'awa@example.com']);
    $unknown = $this->post('/mot-de-passe-oublie', ['email' => 'inconnu@example.com']);

    expect($unknown->getSession()->get('status'))->toBe($known->getSession()->get('status'));
    Notification::assertCount(1);
});

test('le bon code permet de changer le mot de passe, une seule fois', function () {
    $code = requestResetCode('awa@example.com');

    $this->post('/reinitialiser-mot-de-passe', [
        'email' => 'awa@example.com',
        'code' => $code,
        'password' => 'nouveau-mdp',
        'password_confirmation' => 'nouveau-mdp',
    ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

    $this->post('/connexion', ['login' => 'awa@example.com', 'password' => 'nouveau-mdp']);
    $this->assertAuthenticatedAs($this->user);

    // Le code est consommé
    expect(DB::table('password_reset_tokens')->count())->toBe(0);
});

test('un mauvais code est refusé', function () {
    requestResetCode('awa@example.com');

    $this->post('/reinitialiser-mot-de-passe', [
        'email' => 'awa@example.com',
        'code' => '000000',
        'password' => 'nouveau-mdp',
        'password_confirmation' => 'nouveau-mdp',
    ])->assertSessionHasErrors(['code' => 'Code invalide ou expiré.']);
});

test('le code expire après 15 minutes', function () {
    $code = requestResetCode('awa@example.com');
    $this->travel(16)->minutes();

    $this->post('/reinitialiser-mot-de-passe', [
        'email' => 'awa@example.com',
        'code' => $code,
        'password' => 'nouveau-mdp',
        'password_confirmation' => 'nouveau-mdp',
    ])->assertSessionHasErrors(['code' => 'Code invalide ou expiré.']);
});

test('après 5 mauvais codes, même le bon est refusé', function () {
    $code = requestResetCode('awa@example.com');
    $payload = ['email' => 'awa@example.com', 'password' => 'nouveau-mdp', 'password_confirmation' => 'nouveau-mdp'];

    foreach (range(1, 5) as $i) {
        $this->post('/reinitialiser-mot-de-passe', [...$payload, 'code' => '000000']);
    }

    $this->post('/reinitialiser-mot-de-passe', [...$payload, 'code' => $code])
        ->assertSessionHasErrors(['code' => "Trop d'essais. Demandez un nouveau code."]);
});
