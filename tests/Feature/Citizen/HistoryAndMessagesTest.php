<?php

use App\Enums\DeclarationStatus;
use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\User;

/*
| Historique et Messages : docs/regles-et-parcours.md, sections 5, 9 et 12.
*/

beforeEach(function () {
    $this->citizen = User::factory()->create();
});

describe('Historique', function () {
    test('toutes mes déclarations, y compris retrouvées et restituées, jamais celles des autres', function () {
        Declaration::factory()->lost()->for($this->citizen)->create(['title' => 'Perte en cours', 'created_at' => now()->subDays(3)]);
        Declaration::factory()->lost()->for($this->citizen)->create(['title' => 'Perte retrouvée', 'created_at' => now()->subDays(2)])
            ->forceFill(['status' => DeclarationStatus::Found])->save();
        Declaration::factory()->mine()->for($this->citizen)->create(['title' => 'Ma fiche', 'created_at' => now()->subDay()]);
        Declaration::factory()->lost()->create(['title' => "Perte d'un autre"]);

        $this->actingAs($this->citizen)->get('/citoyen/historique')->assertOk()
            ->assertSeeInOrder(['Ma fiche', 'Perte retrouvée', 'Perte en cours'])   // plus récent d'abord
            ->assertSee('Déclaré perdu')
            ->assertSee('Enregistré comme vôtre')
            ->assertDontSee("Perte d'un autre");
    });

    test('"Remettre en recherche" seulement sur une perte retrouvée', function () {
        Declaration::factory()->lost()->for($this->citizen)->create();
        Declaration::factory()->lost()->for($this->citizen)->create()->forceFill(['status' => DeclarationStatus::Found])->save();
        Declaration::factory()->lost()->for($this->citizen)->create()->forceFill(['status' => DeclarationStatus::Returned])->save();

        $html = $this->actingAs($this->citizen)->get('/citoyen/historique')->getContent();

        expect(substr_count($html, 'title="En cas d\'erreur"'))->toBe(1);
    });

    test('historique vide', function () {
        $this->actingAs($this->citizen)->get('/citoyen/historique')->assertSee('Aucun historique pour le moment');
    });
});

describe('Messages', function () {
    test('je vois les messages reçus au sujet de mes déclarations, avec de quoi répondre', function () {
        $declaration = Declaration::factory()->found()->for($this->citizen)->create(['title' => 'Samsung trouvé']);
        ContactMessage::factory()->for($declaration)->create([
            'sender_name' => 'Moussa Traoré', 'sender_email' => 'moussa@example.com', 'message' => "C'est peut-être le mien",
        ]);
        ContactMessage::factory()->create(['sender_name' => 'Message pour un autre']);

        $this->actingAs($this->citizen)->get('/citoyen/messages')->assertOk()
            ->assertSee('Moussa Traoré')
            ->assertSee('À propos de « Samsung trouvé »')
            ->assertSee('mailto:moussa@example.com', false)
            ->assertDontSee('Message pour un autre');
    });

    test('le menu compte les messages non lus', function () {
        $declaration = Declaration::factory()->for($this->citizen)->create();
        ContactMessage::factory()->count(2)->for($declaration)->create();
        ContactMessage::factory()->read()->for($declaration)->create();

        $html = $this->actingAs($this->citizen)->get('/citoyen')->getContent();

        expect($html)->toMatch('/data-menu="messages".*?text-gray-400">2</s');
    });

    test('marquer un message comme lu', function () {
        $message = ContactMessage::factory()->for(Declaration::factory()->for($this->citizen))->create();

        $this->actingAs($this->citizen)->from('/citoyen/messages')
            ->post(route('citizen.messages.read', $message))
            ->assertRedirect('/citoyen/messages');

        expect($message->fresh()->read_at)->not->toBeNull();
    });

    test("impossible de marquer lu le message de quelqu'un d'autre", function () {
        $message = ContactMessage::factory()->create();

        $this->actingAs($this->citizen)->post(route('citizen.messages.read', $message))->assertForbidden();

        expect($message->fresh()->read_at)->toBeNull();
    });
});
