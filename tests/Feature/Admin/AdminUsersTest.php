<?php

use App\Enums\DeclarationStatus;
use App\Models\Declaration;
use App\Models\User;
use App\Notifications\AccountReactivated;
use App\Notifications\AccountSuspended;
use App\Notifications\MatchFound;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

/*
| Admin : utilisateurs — liste, fiche, suspension / réactivation
| (docs/regles-et-parcours.md, section 14).
*/

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->citizen = User::factory()->create([
        'first_name' => 'Awa', 'last_name' => 'Ouédraogo', 'email' => 'awa@example.com', 'phone' => '+22670112233', 'city' => 'Koudougou',
    ]);
});

function suspend(User $user, string $reason = 'Déclarations frauduleuses répétées.')
{
    return test()->actingAs(test()->admin)->post(route('admin.users.suspend', $user), ['reason' => $reason]);
}

describe('liste et fiche', function () {
    test('seulement les citoyens, avec recherche et état du compte', function () {
        User::factory()->authority()->create(['authority_name' => 'Commissariat X']);
        User::factory()->create(['first_name' => 'Issa', 'suspended_at' => now(), 'suspension_reason' => 'x']);

        $this->actingAs($this->admin)->get('/admin/utilisateurs')->assertOk()
            ->assertSee('Awa Ouédraogo')
            ->assertDontSee('Commissariat X');
        $this->actingAs($this->admin)->get('/admin/utilisateurs?q=70112233')->assertSee('data-total="1"', false)->assertSee('Awa Ouédraogo');
        $this->actingAs($this->admin)->get('/admin/utilisateurs?etat=suspendus')->assertSee('Issa')->assertDontSee('Awa Ouédraogo');
    });

    test('fiche : profil, chiffres, déclarations', function () {
        Declaration::factory()->count(2)->lost()->for($this->citizen)->create();

        $this->actingAs($this->admin)->get(route('admin.users.show', $this->citizen))->assertOk()
            ->assertSee('awa@example.com')
            ->assertSee('+22670112233')
            ->assertSee('data-table', false)
            ->assertSee('Suspendre le compte');
    });

    test("pas de fiche ici pour une autorité ou l'admin", function () {
        $this->actingAs($this->admin)->get(route('admin.users.show', User::factory()->authority()->create()))->assertNotFound();
    });

    test("réservé à l'admin", function () {
        $this->actingAs($this->citizen)->get('/admin/utilisateurs')->assertNotFound();
    });
});

describe('suspension', function () {
    test('motif obligatoire ; le citoyen est prévenu par email', function () {
        suspend($this->citizen, 'court')->assertSessionHasErrorsIn('suspend', 'reason');
        expect($this->citizen->fresh()->isSuspended())->toBeFalse();

        suspend($this->citizen)->assertSessionHasNoErrors();

        expect($this->citizen->fresh()->isSuspended())->toBeTrue()
            ->and($this->citizen->fresh()->suspension_reason)->toBe('Déclarations frauduleuses répétées.');
        Notification::assertSentTo(new AnonymousNotifiable, AccountSuspended::class,
            fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'awa@example.com');
    });

    test('un compte suspendu ne peut plus se connecter, même avec le bon mot de passe', function () {
        suspend($this->citizen);
        auth()->logout();

        $this->post('/connexion', ['login' => 'awa@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['login' => "Ce compte est suspendu. Contactez l'équipe GesKa pour en savoir plus."]);
        $this->assertGuest();
    });

    test('une session déjà ouverte est fermée à la requête suivante', function () {
        $this->actingAs($this->citizen)->get('/citoyen')->assertOk();
        $this->citizen->forceFill(['suspended_at' => now(), 'suspension_reason' => 'x'])->save();

        $this->actingAs($this->citizen->fresh())->get('/citoyen')->assertRedirect(route('login'));
        $this->assertGuest();
    });

    test('ses déclarations disparaissent des rapprochements ; la vérification les signale toujours', function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->citizen)->create(['title' => 'Tecno de Awa', 'identifier' => '356938035643809']);
        suspend($this->citizen);
        auth()->logout();

        $this->get('/verifier?category=phone&identifier=356938035643809')->assertSee('data-verification="flagged"', false);

        // Un objet trouvé au même numéro ne la rapproche pas
        $this->actingAs(User::factory()->create())->post('/citoyen/declarer', [
            'type' => 'found', 'category' => 'phone', 'brand' => 'Tecno', 'identifier' => '356938035643809',
            'description' => 'Trouvé', 'event_date' => now()->toDateString(), 'city' => 'Kaya', 'location' => 'Gare',
        ])->assertSessionHasNoErrors();
        Notification::assertNotSentTo($this->citizen, MatchFound::class);
    });

    test('refusée pendant une restitution en cours', function () {
        Declaration::factory()->lost()->for($this->citizen)->create(['status' => DeclarationStatus::InProgress]);

        suspend($this->citizen)->assertSessionHasErrors('status');
        expect($this->citizen->fresh()->isSuspended())->toBeFalse();
    });

    test('un compte autorité se suspend aussi (compte compromis : rien n\'est supprimé)', function () {
        $authority = User::factory()->authority()->create();

        suspend($authority)->assertSessionHasNoErrors();
        expect($authority->fresh()->isSuspended())->toBeTrue();
    });

    test('réactiver : de nouveau rapprochée, le citoyen est prévenu', function () {
        Declaration::factory()->lost()->phone()->for($this->citizen)->create(['title' => 'Tecno de Awa', 'identifier' => '356938035643809']);
        suspend($this->citizen);

        $this->actingAs($this->admin)->post(route('admin.users.reactivate', $this->citizen))->assertSessionHasNoErrors();

        expect($this->citizen->fresh()->isSuspended())->toBeFalse();
        Notification::assertSentTo($this->citizen, AccountReactivated::class);
        $this->actingAs(User::factory()->create())->post('/citoyen/declarer', [
            'type' => 'found', 'category' => 'phone', 'brand' => 'Tecno', 'identifier' => '356938035643809',
            'description' => 'Trouvé', 'event_date' => now()->toDateString(), 'city' => 'Kaya', 'location' => 'Gare',
        ])->assertSessionHasNoErrors();
        Notification::assertSentTo($this->citizen, MatchFound::class);
    });
});
