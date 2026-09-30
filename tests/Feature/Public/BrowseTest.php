<?php

use App\Enums\DeclarationStatus;
use App\Enums\IdDocumentType;
use App\Enums\NotifyChannel;
use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use Illuminate\Support\Facades\Notification;

/*
| Parcourir et Contacter : docs/regles-et-parcours.md, sections 9 et 13.
*/

beforeEach(function () {
    Notification::fake();
});

describe('Parcourir', function () {
    test('seulement les pertes recherchées et les objets trouvés disponibles', function () {
        Declaration::factory()->lost()->create(['title' => 'Perte recherchée']);
        Declaration::factory()->found()->create(['title' => 'Trouvé disponible']);
        Declaration::factory()->mine()->create(['title' => 'Fiche privée']);
        Declaration::factory()->lost()->create(['title' => 'Perte retrouvée', 'status' => DeclarationStatus::Found]);
        Declaration::factory()->found()->create(['title' => 'En restitution', 'status' => DeclarationStatus::InProgress]);
        Declaration::factory()->found()->create(['title' => 'Déjà restitué', 'status' => DeclarationStatus::Returned]);

        $this->get('/parcourir')->assertOk()
            ->assertSee('Perte recherchée')
            ->assertSee('Trouvé disponible')
            ->assertDontSee('Fiche privée')
            ->assertDontSee('Perte retrouvée')
            ->assertDontSee('En restitution')
            ->assertDontSee('Déjà restitué');
    });

    test('jamais le numéro ni le nom du déclarant', function () {
        $owner = User::factory()->create(['first_name' => 'Moussa', 'last_name' => 'Traoré', 'phone' => '+22670998877']);
        Declaration::factory()->lost()->phone()->for($owner)->create(['identifier' => '356938035643809']);
        Declaration::factory()->found()->idDocument(IdDocumentType::Cnib)->create(['identifier' => 'B123456789']);

        $this->get('/parcourir')
            ->assertDontSee('356938035643809')
            ->assertDontSee('B123456789')
            ->assertDontSee('Moussa')
            ->assertDontSee('+22670998877');
    });

    test('filtres : type, catégorie, ville, recherche', function () {
        Declaration::factory()->lost()->phone()->create(['title' => 'Tecno Spark', 'city' => 'Koudougou', 'location' => 'Gare']);
        Declaration::factory()->found()->computer()->create(['title' => 'Dell Latitude', 'city' => 'Ouagadougou', 'location' => 'Université']);

        $this->get('/parcourir?type=found')->assertSee('Dell Latitude')->assertDontSee('Tecno Spark');
        $this->get('/parcourir?category=phone')->assertSee('Tecno Spark')->assertDontSee('Dell Latitude');
        $this->get('/parcourir?city=Koudougou')->assertSee('Tecno Spark')->assertDontSee('Dell Latitude');
        $this->get('/parcourir?q=univers')->assertSee('Dell Latitude')->assertDontSee('Tecno Spark');
        $this->get('/parcourir?q=100%25')->assertOk()->assertSee('data-total="0"', false);
    });

    test('15 objets par page, les filtres sont conservés d\'une page à l\'autre', function () {
        Declaration::factory()->count(17)->lost()->phone()->create();

        $this->get('/parcourir?category=phone')
            ->assertSee('Page 1 sur 2')
            ->assertSee('page=2', false)
            ->assertSee('category=phone&amp;page=2', false);
        expect(substr_count($this->get('/parcourir')->getContent(), 'data-browse='))->toBe(15);
    });

    test('lien Parcourir actif dans la navbar', function () {
        expect($this->get('/parcourir')->getContent())->toMatch('/data-nav="browse"\s+aria-current="page"/');
    });
});

describe('Contacter', function () {
    beforeEach(function () {
        $this->owner = User::factory()->create(['email' => 'proprietaire@example.com', 'notify_channel' => NotifyChannel::Email]);
        $this->declaration = Declaration::factory()->found()->for($this->owner)->create(['title' => 'Samsung trouvé']);
    });

    test('un visiteur écrit au déclarant : message enregistré et relayé avec Reply-To', function () {
        $this->post(route('browse.contact', $this->declaration), [
            'sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => "C'est mon téléphone, coque rouge.",
        ])->assertSessionHasNoErrors()->assertSessionHas('status');

        $message = ContactMessage::sole();
        expect($message->declaration_id)->toBe($this->declaration->id)
            ->and($message->sender_id)->toBeNull()
            ->and($message->sender_email)->toBe('awa@example.com');

        Notification::assertSentTo($this->owner, ContactMessageReceived::class, function ($notification, $channels) {
            $mail = $notification->toMail($this->owner);

            return in_array('mail', $channels, true) && $mail->replyTo === [['awa@example.com', 'Awa']];
        });
    });

    test("l'expéditeur ne voit jamais l'email du déclarant", function () {
        $this->from('/parcourir')->followingRedirects()->post(route('browse.contact', $this->declaration), [
            'sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => "C'est mon téléphone, coque rouge.",
        ])->assertDontSee('proprietaire@example.com');
    });

    test('connecté : nom et email du compte, jamais saisis', function () {
        $sender = User::factory()->create(['first_name' => 'Issa', 'last_name' => 'Sawadogo']);

        $this->actingAs($sender)->post(route('browse.contact', $this->declaration), ['message' => 'Je crois que c\'est le mien.'])
            ->assertSessionHasNoErrors();
        expect(ContactMessage::sole()->sender_id)->toBe($sender->id)
            ->and(ContactMessage::sole()->sender_name)->toBe('Issa Sawadogo');

        $this->actingAs($sender)->post(route('browse.contact', $this->declaration), [
            'sender_email' => 'autre@example.com', 'message' => 'Je crois que c\'est le mien.',
        ])->assertSessionHasErrorsIn('contact', 'sender_email');
    });

    test('champs obligatoires ; la fenêtre se rouvre avec les erreurs', function () {
        $this->from('/parcourir')->post(route('browse.contact', $this->declaration), [
            'declaration_id' => $this->declaration->id, 'declaration_title' => 'Samsung trouvé', 'message' => 'court',
        ])->assertRedirect('/parcourir')->assertSessionHasErrorsIn('contact', ['sender_name', 'sender_email', 'message']);

        $this->from('/parcourir')->followingRedirects()->post(route('browse.contact', $this->declaration), [
            'declaration_id' => $this->declaration->id, 'declaration_title' => 'Samsung trouvé', 'message' => 'court',
        ])->assertSee('open: true', false)
            ->assertSee('Le champ message doit contenir au moins 10 caractères.');
        expect(ContactMessage::count())->toBe(0);
    });

    test('pas de message à sa propre déclaration, ni à un objet qui n\'est plus visible', function () {
        $this->actingAs($this->owner)->post(route('browse.contact', $this->declaration), ['message' => 'Message à moi-même'])
            ->assertSessionHasErrorsIn('contact', 'message');
        $this->actingAs($this->owner)->get('/parcourir')->assertSee('Votre déclaration');

        $this->declaration->forceFill(['status' => DeclarationStatus::Returned])->save();
        $this->post(route('browse.contact', $this->declaration), [
            'sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => "C'est mon téléphone, coque rouge.",
        ])->assertNotFound();

        $this->post(route('browse.contact', Declaration::factory()->mine()->create()), [
            'sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => "C'est mon téléphone, coque rouge.",
        ])->assertNotFound();
    });

    test('au-delà de 5 messages en 10 minutes, refusé', function () {
        $data = ['sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => "C'est mon téléphone, coque rouge."];
        foreach (range(1, 5) as $i) {
            $this->post(route('browse.contact', $this->declaration), $data)->assertRedirect();
        }

        $this->post(route('browse.contact', $this->declaration), $data)->assertStatus(429);
    });

    test('le message apparaît dans les Messages du déclarant', function () {
        $this->post(route('browse.contact', $this->declaration), [
            'sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => 'Coque rouge, fond d\'écran plage.',
        ]);

        $this->actingAs($this->owner)->get('/citoyen/boite-de-reception')
            ->assertSee('Awa')
            ->assertSee('Samsung trouvé')
            ->assertSee('mailto:awa@example.com', false);
    });
});
