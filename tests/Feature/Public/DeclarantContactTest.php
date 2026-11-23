<?php

use App\Enums\NotifyChannel;
use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use Illuminate\Support\Facades\Notification;

/*
| « Laisser un message » au déclarant, après vérification du numéro exact :
| docs/regles-et-parcours.md, sections 8, 9 et 13. Plus de page « Parcourir ».
*/

beforeEach(function () {
    Notification::fake();
    $this->owner = User::factory()->create(['email' => 'proprietaire@example.com', 'notify_channel' => NotifyChannel::Email]);
    $this->declaration = Declaration::factory()->found()->phone()->for($this->owner)->create(['title' => 'Samsung trouvé', 'identifier' => '356938035643809']);
});

/** Vérifie le numéro exact de l'objet : c'est ce qui autorise à écrire à son déclarant */
function checkObjectNumber(?User $user = null): void
{
    ($user ? test()->actingAs($user) : test())->get('/verifier?category=phone&identifier=356938035643809')->assertOk();
}

describe('plus de page Parcourir', function () {
    test("l'adresse n'existe plus, et aucun lien n'y mène", function () {
        $this->get('/parcourir')->assertNotFound();

        foreach (['/', '/contact', '/faq', '/a-propos', '/verifier'] as $page) {
            $this->get($page)->assertDontSee('data-nav="browse"', false)->assertDontSee('/parcourir', false);
        }
    });

    test("l'espace autorité garde « Tous mes signalements »", function () {
        $this->actingAs(User::factory()->authority()->create())->get('/autorite/parcourir')->assertOk();
    });
});

describe('laisser un message', function () {
    test('sans avoir vérifié le numéro, le déclarant est injoignable', function () {
        $this->post(route('declarations.contact', $this->declaration), [
            'sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => "C'est mon téléphone, coque rouge.",
        ])->assertNotFound();

        expect(ContactMessage::count())->toBe(0);
    });

    test('un visiteur écrit au déclarant : message enregistré, relayé sans son adresse email', function () {
        checkObjectNumber();

        $this->post(route('declarations.contact', $this->declaration), [
            'sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => "C'est mon téléphone, coque rouge.",
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        $message = ContactMessage::sole();
        expect($message->declaration_id)->toBe($this->declaration->id)
            ->and($message->sender_id)->toBeNull()
            ->and($message->sender_email)->toBe('awa@example.com');

        Notification::assertSentTo($this->owner, ContactMessageReceived::class, function ($notification, $channels) {
            $mail = $notification->toMail($this->owner);

            return in_array('mail', $channels, true) && $mail->replyTo === []
                && ! str_contains(implode(' ', $mail->introLines), 'awa@example.com');
        });
    });

    test("l'expéditeur ne voit jamais l'email du déclarant", function () {
        checkObjectNumber();

        $this->from('/verifier?category=phone&identifier=356938035643809')->followingRedirects()->post(route('declarations.contact', $this->declaration), [
            'sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => "C'est mon téléphone, coque rouge.",
        ])->assertDontSee('proprietaire@example.com');
    });

    test('connecté : nom et email du compte, jamais saisis', function () {
        $sender = User::factory()->create(['first_name' => 'Issa', 'last_name' => 'Sawadogo']);
        checkObjectNumber($sender);

        $this->actingAs($sender)->post(route('declarations.contact', $this->declaration), ['message' => 'Je crois que c\'est le mien.'])
            ->assertSessionHasNoErrors();
        expect(ContactMessage::sole()->sender_id)->toBe($sender->id)
            ->and(ContactMessage::sole()->sender_name)->toBe('Issa Sawadogo');

        $this->actingAs($sender)->post(route('declarations.contact', $this->declaration), [
            'sender_email' => 'autre@example.com', 'message' => 'Je crois que c\'est le mien.',
        ])->assertSessionHasErrorsIn('contact', 'sender_email');
    });

    test('champs obligatoires', function () {
        checkObjectNumber();

        $this->post(route('declarations.contact', $this->declaration), ['message' => 'court'])
            ->assertSessionHasErrorsIn('contact', ['sender_name', 'sender_email', 'message']);
        expect(ContactMessage::count())->toBe(0);
    });

    test('pas de message à sa propre déclaration', function () {
        // Vérifier son propre numéro n'autorise pas à s'écrire (ObjectConsultation)
        checkObjectNumber($this->owner);

        $this->actingAs($this->owner)->post(route('declarations.contact', $this->declaration), ['message' => 'Message à moi-même'])
            ->assertNotFound();
        expect(ContactMessage::count())->toBe(0);
    });

    test('au-delà de 5 messages en 10 minutes, refusé', function () {
        checkObjectNumber();
        $data = ['sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => "C'est mon téléphone, coque rouge."];
        foreach (range(1, 5) as $i) {
            $this->post(route('declarations.contact', $this->declaration), $data)->assertRedirect();
        }

        $this->post(route('declarations.contact', $this->declaration), $data)->assertStatus(429);
    });

    test('le message apparaît dans les Messages du déclarant', function () {
        checkObjectNumber();
        $this->post(route('declarations.contact', $this->declaration), [
            'sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => 'Coque rouge, fond d\'écran plage.',
        ]);

        $this->actingAs($this->owner)->get('/citoyen/boite-de-reception')
            ->assertSee('Awa — Samsung trouvé')
            ->assertDontSee('awa@example.com');
    });
});
