<?php

use App\Enums\DeclarationStatus;
use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\User;
use App\Notifications\MatchFound;
use App\Notifications\ObjectConsulted;
use App\Notifications\RegisteredObjectFound;
use Illuminate\Support\Facades\Notification;

/*
| Objet déclaré trouvé alors qu'un autre compte l'a enregistré dans "C'est à moi" :
| docs/regles-et-parcours.md, sections 8 et 10.
*/

const REGISTERED_IMEI = '356938035643809';

beforeEach(function () {
    Notification::fake();
    $this->owner = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Traoré']);
    $this->finder = User::factory()->create(['first_name' => 'Issa', 'last_name' => 'Kaboré']);
    $this->record = Declaration::factory()->mine()->phone()->for($this->owner)->create(['identifier' => REGISTERED_IMEI, 'title' => 'Tecno Camon']);
});

function declareFound(User $user)
{
    return test()->actingAs($user)->post(route($user->isAuthority() ? 'authority.declare.store' : 'citizen.declare.store'), [
        'type' => 'found', 'category' => 'phone', 'identifier' => REGISTERED_IMEI, 'brand' => 'Tecno', 'description' => 'Trouvé par terre',
        'event_date' => now()->toDateString(), 'city' => 'Kaya', 'location' => 'Gare routière',
    ])->assertSessionHasNoErrors();
}

function foundPhone(User $finder): Declaration
{
    return Declaration::factory()->found()->phone()->for($finder)->create(['identifier' => REGISTERED_IMEI]);
}

function checkRegistered()
{
    return test()->get(route('verify', ['category' => 'phone', 'identifier' => REGISTERED_IMEI]))->assertOk();
}

describe('alerte au propriétaire', function () {
    test('prévenu dès la déclaration, sans le nom du citoyen ; « Je l\'ai perdu » lance le rapprochement', function () {
        declareFound($this->finder);

        Notification::assertSentToTimes($this->owner, RegisteredObjectFound::class, 1);
        Notification::assertSentTo($this->owner, RegisteredObjectFound::class, function (RegisteredObjectFound $n, array $channels) {
            $data = $n->toArray($this->owner);
            expect($channels)->toBe(['database', 'mail'])
                ->and($data['urgent'])->toBeTrue()
                ->and($data['link'])->toBe(route('citizen.declarations.show', $this->record, absolute: false))
                ->and($data['message'])->toContain('Tecno Camon', 'Kaya')->not->toContain('Issa')
                ->and((string) $n->toMail($this->owner)->render())->toContain('Tecno Camon');

            return true;
        });

        $this->actingAs($this->owner)->post(route('citizen.declarations.lose-again', $this->record), [
            'event_date' => now()->toDateString(), 'city' => 'Kaya', 'location' => 'Gare routière',
        ])->assertSessionHasNoErrors();
        Notification::assertSentTo($this->owner, MatchFound::class);
    });

    test('déclaré trouvé par une autorité : le service est nommé', function () {
        $police = User::factory()->authority()->create(['authority_name' => 'Police de Kaya']);
        declareFound($police);

        Notification::assertSentTo($this->owner, RegisteredObjectFound::class,
            fn ($n) => str_contains($n->toArray($this->owner)['message'], 'par Police de Kaya'));
    });

    test('pas d\'alerte : compte suspendu, sa propre fiche, ou objet déjà déclaré perdu (rapprochement)', function (string $case) {
        if ($case === 'suspendu') {
            $this->owner->forceFill(['suspended_at' => now()])->save();
        }
        if ($case === 'perdu') {
            $this->record->forceFill(['status' => DeclarationStatus::Lost])->save();
            Declaration::factory()->lost()->phone()->for($this->owner)->create(['identifier' => REGISTERED_IMEI]);
        }
        declareFound($case === 'sa fiche' ? $this->owner : $this->finder);

        Notification::assertNotSentTo($this->owner, RegisteredObjectFound::class);
        $case === 'perdu' && Notification::assertSentTo($this->owner, MatchFound::class);
    })->with(['suspendu', 'sa fiche', 'perdu']);
});

describe('avertissement orange', function () {
    test('visiteur : averti, sans aucun nom ; son message va au propriétaire', function () {
        $found = foundPhone($this->finder);

        checkRegistered()
            ->assertSee('data-registered-owner', false)
            ->assertSee('Déclaré trouvé, mais un propriétaire est enregistré')
            ->assertSee('bg-amber-50 border-amber-200', false)
            ->assertSee('Prévenir son propriétaire')
            ->assertSee(route('declarations.contact', $this->record), false)
            ->assertDontSee(route('declarations.contact', $found), false)
            ->assertDontSee('data-declare-link', false)
            ->assertDontSee('Awa')->assertDontSee('Issa');

        $message = ['sender_name' => 'Ali', 'sender_email' => 'ali@example.com', 'message' => 'On me propose cet appareil.'];
        $this->post(route('declarations.contact', $found), $message)->assertNotFound();
        $this->post(route('declarations.contact', $this->record), $message)->assertSessionHasNoErrors();
        expect(ContactMessage::sole()->declaration_id)->toBe($this->record->id);
        Notification::assertSentTo($this->finder, ObjectConsulted::class); // comme pour tout objet trouvé vérifié
    });

    test('celui qui l\'a déclaré trouvé est averti aussi et peut écrire au propriétaire', function () {
        foundPhone($this->finder);

        $this->actingAs($this->finder);
        checkRegistered()->assertSee('data-registered-owner', false)->assertSee('Awa Traoré');
        $this->post(route('declarations.contact', $this->record), ['message' => 'Je pense avoir votre téléphone.'])->assertSessionHasNoErrors();
    });

    test('le propriétaire voit que son objet a été trouvé et écrit au trouveur', function () {
        $found = foundPhone($this->finder);

        $this->actingAs($this->owner);
        checkRegistered()->assertDontSee('data-registered-owner', false)
            ->assertSee(route('declarations.contact', $found), false);
    });

    test('autorité : les deux déclarants sont affichés', function () {
        foundPhone($this->finder);
        $query = ['category' => 'phone', 'identifier' => REGISTERED_IMEI];

        $this->actingAs(User::factory()->authority()->create());
        foreach (['verify', 'authority.home'] as $route) {
            $this->get(route($route, $query))->assertOk()
                ->assertSee('Déclaré trouvé par Issa Kaboré')
                ->assertSee('la propriété de Awa Traoré')
                ->assertSee($this->owner->email)->assertSee($this->finder->email);
        }
    });

    test('sans propriétaire enregistré, un objet trouvé reste vert', function () {
        $this->record->forceDelete();
        foundPhone($this->finder);

        checkRegistered()->assertDontSee('data-registered-owner', false)
            ->assertSee("Quelqu'un a déclaré avoir trouvé cet objet")->assertSee('bg-green-50', false);
    });
});
