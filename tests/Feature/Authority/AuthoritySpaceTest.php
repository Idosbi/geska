<?php

use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\IdDocumentType;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Models\User;
use App\Notifications\MatchFound;
use App\Notifications\RestitutionCompleted;
use App\Notifications\RestitutionStarted;
use Illuminate\Support\Facades\Notification;

/*
| Espace autorité : « l'espace citoyen avec des options en plus »
| (docs/regles-et-parcours.md, section 15).
*/

beforeEach(function () {
    Notification::fake();
    $this->authority = User::factory()->authority()->create(['authority_name' => 'Commissariat central de Ouagadougou']);
});

test("menu de l'autorité : signalements, jamais C'est à moi ni avis", function () {
    $html = $this->actingAs($this->authority)->get('/autorite')->assertOk()
        ->assertSee('Commissariat central de Ouagadougou')
        ->assertSee('Compte officiel')
        ->getContent();

    preg_match_all('/data-menu="([a-z]+)"/', $html, $keys);
    expect($keys[1])->toBe(['overview', 'browse', 'lost', 'found', 'returned', 'inbox', 'help', 'settings'])
        ->and($html)->toContain('Perdus / volés')
        ->and($html)->toContain('Saisis / trouvés')
        ->and($html)->not->toContain("C'est à moi");
});

test("chaque espace reste réservé à son rôle", function () {
    $citizen = User::factory()->create();

    $this->actingAs($this->authority)->get('/citoyen/c-est-a-moi')->assertForbidden();
    $this->actingAs($this->authority)->get('/citoyen/objets-perdus')->assertForbidden();
    $this->actingAs($citizen)->get('/autorite/objets-trouves')->assertForbidden();
});

test('les pages communes existent aussi dans /autorite, avec les liens de cet espace', function (string $url) {
    $this->actingAs($this->authority)->get($url)->assertOk()->assertDontSee('/citoyen/', false);
})->with(['/autorite', '/autorite/objets-perdus', '/autorite/objets-trouves', '/autorite/objets-restitues',
    '/autorite/declarer', '/autorite/boite-de-reception', '/autorite/aide', '/autorite/parametres']);

describe('signalements', function () {
    test('un objet saisi est officiel, et apparaît dans « Saisis / trouvés »', function () {
        $this->actingAs($this->authority)->post('/autorite/declarer', [
            'type' => 'found', 'category' => 'id_document', 'id_document_type' => 'cnib', 'identifier' => 'B123456789',
            'event_date' => now()->toDateString(), 'city' => 'Ouagadougou', 'location' => 'Commissariat central',
        ])->assertSessionHasNoErrors()->assertRedirect(route('authority.found'));

        $declaration = Declaration::sole();
        expect($declaration->is_official)->toBeTrue()
            ->and($declaration->user_id)->toBe($this->authority->id);

        $this->actingAs($this->authority)->get('/autorite/objets-trouves')
            ->assertSee('Saisis / trouvés')
            ->assertSee(route('authority.declarations.show', $declaration), false);
        $this->actingAs($this->authority)->get(route('authority.declarations.show', $declaration))->assertOk()
            ->assertSee(route('authority.found').'"', false);
    });

    test("jamais « C'est à moi » : ni dans le formulaire, ni côté serveur", function () {
        $this->actingAs($this->authority)->get('/autorite/declarer?type=mine')
            ->assertSee('Perdu / volé')
            ->assertSee('Saisi / trouvé')
            ->assertDontSee('value="mine"', false)
            ->assertDontSee("C'est à moi");

        $this->actingAs($this->authority)->post('/autorite/declarer', [
            'type' => 'mine', 'category' => 'phone', 'brand' => 'Tecno', 'model' => 'Spark 10', 'identifier' => '356938035643809',
        ])->assertSessionHasErrors('type');
        expect(Declaration::count())->toBe(0);
    });

    test('le formulaire annonce un signalement officiel', function () {
        $this->actingAs($this->authority)->get('/autorite/declarer?type=found')
            ->assertSee('Signaler un objet saisi ou trouvé')
            ->assertSee('Signalement officiel');
    });
});

describe('restitution avec un citoyen', function () {
    beforeEach(function () {
        $this->citizen = User::factory()->create();
        $this->seized = Declaration::factory()->found()->idDocument(IdDocumentType::Cnib)->for($this->authority)
            ->create(['identifier' => 'B123456789', 'is_official' => true]);
        $this->loss = Declaration::factory()->lost()->idDocument(IdDocumentType::Cnib)->for($this->citizen)
            ->create(['identifier' => 'B123456789']);
    });

    test("le citoyen reconnaît sa pièce : l'autorité est prévenue avec un lien dans SON espace", function () {
        $this->actingAs($this->citizen)->post(route('citizen.matches.claim', [$this->loss, $this->seized]))->assertSessionHasNoErrors();

        Notification::assertSentTo($this->authority, RestitutionStarted::class,
            fn ($n) => $n->toArray($this->authority)['link'] === route('authority.declarations.show', $this->seized, absolute: false));
    });

    test("seul le citoyen propriétaire confirme : l'autorité qui a saisi la pièce n'a rien à confirmer", function () {
        $this->actingAs($this->citizen)->post(route('citizen.matches.claim', [$this->loss, $this->seized]));
        $restitution = Restitution::sole();

        $this->actingAs($this->authority)->post(route('authority.restitutions.confirm', $restitution))
            ->assertSessionHasErrors(['restitution' => "C'est le propriétaire de l'objet qui confirme l'avoir récupéré."]);
        expect($this->seized->fresh()->status)->toBe(DeclarationStatus::InProgress);

        $this->actingAs($this->citizen)->post(route('citizen.restitutions.confirm', $restitution))
            ->assertSessionHas('status', 'Restitution terminée : vous avez confirmé avoir récupéré votre objet.');

        expect($this->seized->fresh()->status)->toBe(DeclarationStatus::Returned);
        Notification::assertSentTo($this->authority, RestitutionCompleted::class,
            fn ($n) => $n->link === route('authority.returned', absolute: false));
        $this->actingAs($this->authority)->get('/autorite/objets-restitues')->assertSee(route('authority.declarations.show', $this->seized), false);
    });
});

describe("perte signalée par l'autorité", function () {
    test('correspondance : notification avec un lien dans son espace', function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->authority)->create(['identifier' => '356938035643809', 'is_official' => true]);

        $this->actingAs(User::factory()->create())->post('/citoyen/declarer', [
            'type' => 'found', 'category' => 'phone', 'brand' => 'Samsung', 'identifier' => '356938035643809',
            'description' => 'Trouvé au marché', 'event_date' => now()->toDateString(), 'city' => 'Ouagadougou', 'location' => 'Marché',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($this->authority, MatchFound::class,
            fn ($n) => $n->toArray($this->authority)['link'] === route('authority.declarations.show', $loss, absolute: false));
    });

    test("« Je l'ai retrouvé » ne crée jamais de fiche C'est à moi pour une autorité", function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->authority)->create(['photo_path' => 'declarations/x.jpg']);

        $this->actingAs($this->authority)->post(route('authority.declarations.mark-found', $loss))->assertSessionHasNoErrors();

        expect($loss->fresh()->status)->toBe(DeclarationStatus::Found)
            ->and(Declaration::where('type', DeclarationType::Mine)->count())->toBe(0);
    });
});

test('pas de « Supprimer mon compte » dans les Paramètres de l\'autorité', function () {
    $this->actingAs($this->authority)->get('/autorite/parametres')
        ->assertOk()
        ->assertDontSee('Supprimer mon compte');
});

test('la page détails emploie les libellés de l\'autorité', function () {
    $seized = Declaration::factory()->found()->phone()->for($this->authority)->create(['is_official' => true]);

    $this->actingAs($this->authority)->get(route('authority.declarations.show', $seized))
        ->assertSee('Objet saisi / trouvé')
        ->assertSee('Saisi ou trouvé le');

    $found = Declaration::factory()->found()->phone()->create();
    $this->actingAs($found->user)->get(route('citizen.declarations.show', $found))
        ->assertSee('Objet trouvé')
        ->assertSee('Trouvé le');
});
