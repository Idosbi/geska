<?php

use App\Enums\DeclarationStatus;
use App\Enums\Role;
use App\Enums\TestimonialStatus;
use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\Testimonial;
use App\Models\User;
use App\Notifications\AccountDeleted;
use App\Notifications\AccountDeletionRefused;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
| Mini-admin : docs/regles-et-parcours.md, section 14.
*/

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
});

test("seul l'admin accède au mini-admin", function (string $url) {
    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    $this->actingAs(User::factory()->authority()->create())->get($url)->assertNotFound();
    $this->actingAs($this->admin)->get($url)->assertOk();
})->with(['/admin', '/admin/suppressions', '/admin/avis', '/admin/messages', '/admin/autorites']);

test("menu et compteurs de l'admin", function () {
    User::factory()->count(2)->create(['deletion_requested_at' => now()]);
    ContactMessage::factory()->create(['declaration_id' => null]);
    User::factory()->authority()->create();

    $html = $this->actingAs($this->admin)->get('/admin')->getContent();

    preg_match_all('/data-menu="([a-z]+)"/', $html, $keys);
    // Menu complété par les contrôles de l'équipe (section 14) : doublons, corbeille, signalements, administrateurs, journal, réglages
    expect($keys[1])->toBe(['overview', 'declarations', 'restitutions', 'duplicates', 'trash', 'deletions', 'reports', 'testimonials', 'messages', 'users', 'authorities', 'administrators', 'log', 'settings', 'account'])
        ->and($html)->toContain('data-count="deletions">2<')
        ->and($html)->toContain('data-count="messages">1<')
        ->and($html)->toContain('data-count="authorities">1<');
});

describe('suppressions de compte', function () {
    beforeEach(function () {
        Storage::fake('public');
        $this->citizen = User::factory()->create(['email' => 'awa@example.com', 'deletion_requested_at' => now()]);
    });

    test('la liste montre les demandes en attente seulement', function () {
        User::factory()->create(['email' => 'sans-demande@example.com']);

        $this->actingAs($this->admin)->get('/admin/suppressions')
            ->assertSee('awa@example.com')
            ->assertDontSee('sans-demande@example.com');
    });

    test('valider : compte, déclarations et photos supprimés, email de confirmation', function () {
        Storage::disk('public')->put('declarations/perso.jpg', 'x');
        $declaration = Declaration::factory()->lost()->for($this->citizen)->create(['photo_path' => 'declarations/perso.jpg']);

        $this->actingAs($this->admin)->post(route('admin.deletions.approve', $this->citizen))->assertSessionHas('status');

        expect(User::find($this->citizen->id))->toBeNull()
            ->and(Declaration::find($declaration->id))->toBeNull();
        Storage::disk('public')->assertMissing('declarations/perso.jpg');
        Notification::assertSentTo(new AnonymousNotifiable, AccountDeleted::class,
            fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'awa@example.com');
    });

    test('impossible de valider si une restitution a été lancée depuis la demande', function () {
        Declaration::factory()->found()->for($this->citizen)->create(['status' => DeclarationStatus::InProgress]);

        $this->actingAs($this->admin)->get('/admin/suppressions')->assertSee('Une restitution est en cours');
        $this->actingAs($this->admin)->post(route('admin.deletions.approve', $this->citizen))->assertSessionHasErrors('status');

        expect(User::find($this->citizen->id))->not->toBeNull();
    });

    test('impossible de valider un compte sans demande', function () {
        $other = User::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.deletions.approve', $other))->assertSessionHasErrors('status');
        expect(User::find($other->id))->not->toBeNull();
    });

    test('refuser : motif obligatoire, transmis au citoyen, demande annulée', function () {
        $this->actingAs($this->admin)->post(route('admin.deletions.refuse', $this->citizen), ['reason' => 'court'])
            ->assertSessionHasErrorsIn('refuse', 'reason');

        $this->actingAs($this->admin)->post(route('admin.deletions.refuse', $this->citizen), ['reason' => 'Un objet trouvé doit encore être rendu.'])
            ->assertSessionHas('status');

        expect($this->citizen->fresh()->deletion_requested_at)->toBeNull();
        Notification::assertSentTo($this->citizen, AccountDeletionRefused::class,
            fn ($n) => $n->reason === 'Un objet trouvé doit encore être rendu.');
    });
});

describe('avis', function () {
    test('masquer puis republier ; un avis masqué quitte l\'accueil', function () {
        $testimonial = Testimonial::factory()->create(['message' => 'Service formidable !']);
        $this->get('/')->assertSee('Service formidable !');

        $this->actingAs($this->admin)->patch(route('admin.testimonials.update', $testimonial), ['status' => 'hidden'])->assertSessionHas('status');
        expect($testimonial->fresh()->status)->toBe(TestimonialStatus::Hidden);
        auth()->logout();
        $this->get('/')->assertDontSee('Service formidable !');

        $this->actingAs($this->admin)->patch(route('admin.testimonials.update', $testimonial), ['status' => 'published']);
        expect($testimonial->fresh()->status)->toBe(TestimonialStatus::Published);
    });

    test('filtre par statut', function () {
        Testimonial::factory()->create(['message' => 'Avis visible']);
        Testimonial::factory()->create(['message' => 'Avis caché', 'status' => TestimonialStatus::Hidden]);

        $this->actingAs($this->admin)->get('/admin/avis?statut=hidden')->assertSee('Avis caché')->assertDontSee('Avis visible');
        $this->actingAs($this->admin)->get('/admin/avis')->assertSee('Avis caché')->assertSee('Avis visible');
    });
});

describe("messages à l'équipe", function () {
    test('seulement les messages à l\'équipe, jamais les « Contacter » des déclarants', function () {
        ContactMessage::factory()->create(['declaration_id' => null, 'subject' => 'Partenariat', 'message' => 'Pour l\'équipe']);
        ContactMessage::factory()->create(['message' => 'Pour un déclarant']);

        $this->actingAs($this->admin)->get('/admin/messages')
            ->assertSee('Partenariat')
            ->assertSee('Pour l&#039;équipe', false)
            ->assertDontSee('Pour un déclarant');
    });

    test('marquer comme lu', function () {
        $message = ContactMessage::factory()->create(['declaration_id' => null]);

        $this->actingAs($this->admin)->post(route('admin.messages.read', $message))->assertSessionHas('status');
        expect($message->fresh()->read_at)->not->toBeNull();

        $forDeclarant = ContactMessage::factory()->create();
        $this->actingAs($this->admin)->post(route('admin.messages.read', $forDeclarant))->assertNotFound();
    });
});

describe('comptes autorité', function () {
    function authorityData(array $overrides = []): array
    {
        return [
            'authority_name' => 'Commissariat central de Ouagadougou',
            'authority_code' => 'police-ouaga-centre',
            'city' => 'Ouagadougou',
            'email' => 'commissariat@police.bf',
            'password' => 'motdepasse123',
            'password_confirmation' => 'motdepasse123',
            ...$overrides,
        ];
    }

    test("création : le compte peut se connecter et arrive dans l'espace autorité", function () {
        $this->actingAs($this->admin)->post(route('admin.authorities.store'), authorityData())->assertSessionHasNoErrors();

        $authority = User::where('email', 'commissariat@police.bf')->sole();
        expect($authority->role)->toBe(Role::Authority)
            ->and($authority->authority_code)->toBe('police-ouaga-centre')
            ->and($authority->name)->toBe('Commissariat central de Ouagadougou');

        auth()->logout();
        $this->post('/connexion', ['login' => 'commissariat@police.bf', 'password' => 'motdepasse123'])
            ->assertRedirect(route('authority.home'));
    });

    test('code unique et au bon format, email unique, mot de passe confirmé', function () {
        User::factory()->authority()->create(['authority_code' => 'police-ouaga-centre', 'email' => 'deja@police.bf']);

        $this->actingAs($this->admin)->post(route('admin.authorities.store'), authorityData(['email' => 'deja@police.bf']))
            ->assertSessionHasErrorsIn('authority', ['authority_code', 'email']);
        $this->actingAs($this->admin)->post(route('admin.authorities.store'), authorityData(['authority_code' => 'Police Ouaga', 'password_confirmation' => 'autre']))
            ->assertSessionHasErrorsIn('authority', ['authority_code', 'password']);
    });

    test('suppression : le compte et ses signalements ; refusée pendant une restitution', function () {
        $authority = User::factory()->authority()->create();
        $declaration = Declaration::factory()->found()->for($authority)->create(['is_official' => true]);

        $busy = User::factory()->authority()->create();
        Declaration::factory()->found()->for($busy)->create(['status' => DeclarationStatus::InProgress]);

        $this->actingAs($this->admin)->delete(route('admin.authorities.destroy', $authority))->assertSessionHas('status');
        expect(User::find($authority->id))->toBeNull()->and(Declaration::find($declaration->id))->toBeNull();

        $this->actingAs($this->admin)->delete(route('admin.authorities.destroy', $busy))->assertSessionHasErrors('status');
        expect(User::find($busy->id))->not->toBeNull();

        $this->actingAs($this->admin)->delete(route('admin.authorities.destroy', User::factory()->create()))->assertNotFound();
    });
});
