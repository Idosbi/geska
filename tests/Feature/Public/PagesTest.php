<?php

use App\Models\ContactMessage;
use App\Models\User;
use App\Support\Faq;

/*
| FAQ, À propos, Contact : docs/regles-et-parcours.md, section 13.
*/

test('les pages sont ouvertes à tous et marquées actives dans la navbar', function (string $url, string $key) {
    $html = $this->get($url)->assertOk()->getContent();

    expect($html)->toMatch('/data-nav="'.$key.'"\s+aria-current="page"/');
})->with([
    ['/faq', 'faq'],
    ['/a-propos', 'about'],
    ['/contact', 'contact'],
]);

test('la navbar et le pied de page montrent toutes les pages publiques', function () {
    $html = $this->get('/')->getContent();

    foreach (['faq', 'about', 'contact'] as $key) {
        expect($html)->toContain('data-nav="'.$key.'"');
    }
    // Vérifier : depuis le moteur de recherche de l'accueil et le pied de page, pas dans la barre du haut
    expect($html)->not->toContain('data-nav="verify"')
        ->and($html)->toContain('href="'.route('verify').'"');
});

test('la FAQ publique et « Aide et support » affichent la même liste', function () {
    $first = Faq::items()[0]['q'];

    expect(substr_count($this->get('/faq')->getContent(), 'data-faq'))->toBe(count(Faq::items()));
    $this->get('/faq')->assertSee($first);
    $this->actingAs(User::factory()->create())->get('/citoyen/aide')->assertSee($first);
});

test('À propos : chiffres réels', function () {
    User::factory()->count(3)->create();

    preg_match_all('/data-stat>([^<]+)</', $this->get('/a-propos')->getContent(), $values);
    expect($values[1][2])->toBe('3');
});

describe('Contact', function () {
    test('un visiteur écrit à l\'équipe : message enregistré sans déclaration', function () {
        $this->from('/contact')->post('/contact', [
            'sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'subject' => 'Partenariat', 'message' => 'Bonjour, je représente un marché.',
        ])->assertRedirect('/contact')->assertSessionHas('status');

        $message = ContactMessage::sole();
        expect($message->declaration_id)->toBeNull()
            ->and($message->subject)->toBe('Partenariat')
            ->and($message->sender_email)->toBe('awa@example.com');
    });

    test('connecté : nom et email du compte', function () {
        $user = User::factory()->create(['first_name' => 'Issa', 'last_name' => 'Sawadogo']);

        $this->actingAs($user)->get('/contact')->assertDontSee('name="sender_email"', false)->assertSee($user->email);
        $this->actingAs($user)->post('/contact', ['subject' => 'Question', 'message' => 'Comment supprimer un avis ?'])
            ->assertSessionHasNoErrors();

        expect(ContactMessage::sole()->sender_id)->toBe($user->id)
            ->and(ContactMessage::sole()->sender_name)->toBe('Issa Sawadogo');
    });

    test('champs obligatoires', function () {
        $this->post('/contact', ['message' => 'court'])
            ->assertSessionHasErrors(['sender_name', 'sender_email', 'subject', 'message']);
        expect(ContactMessage::count())->toBe(0);
    });

    test('au-delà de 5 messages en 10 minutes, refusé', function () {
        $data = ['sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'subject' => 'Test', 'message' => 'Un message assez long.'];
        foreach (range(1, 5) as $i) {
            $this->post('/contact', $data)->assertRedirect();
        }

        $this->post('/contact', $data)->assertStatus(429);
    });
});
