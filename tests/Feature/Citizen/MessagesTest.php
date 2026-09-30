<?php

use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\User;

/*
| Messages : docs/regles-et-parcours.md, sections 9 et 12.
*/

beforeEach(function () {
    $this->citizen = User::factory()->create();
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
