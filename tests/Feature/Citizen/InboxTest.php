<?php

use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use App\Notifications\RestitutionCompleted;

/*
| Boîte de réception : notifications + messages « Contacter »
| (docs/regles-et-parcours.md, sections 9, 10 et 12).
*/

beforeEach(function () {
    $this->citizen = User::factory()->create();
    $this->declaration = Declaration::factory()->found()->for($this->citizen)->create(['title' => 'Samsung trouvé']);
});

function receiveMessage(Declaration $declaration, array $attributes = []): ContactMessage
{
    $message = ContactMessage::factory()->for($declaration)->create($attributes);
    $declaration->user->notify(new ContactMessageReceived($message));

    return $message;
}

test('le menu « Boîte de réception » remplace « Messages » ; l\'ancienne adresse redirige', function () {
    $html = $this->actingAs($this->citizen)->get('/citoyen/boite-de-reception')->assertOk()->getContent();

    expect($html)->toMatch('/data-menu="inbox"\s+aria-current="page"/')
        ->and($html)->toContain('Boîte de réception');
    $this->actingAs($this->citizen)->get('/citoyen/messages')->assertRedirect(route('citizen.inbox', ['onglet' => 'messages']));
});

test('toutes les notifications et tous les messages, du plus récent au plus ancien', function () {
    $this->travelTo(now()->subDays(20));
    $this->citizen->notify(new RestitutionCompleted('Ancien objet', '/citoyen/objets-restitues'));
    $this->travelBack();
    foreach (range(1, 12) as $i) {
        $this->citizen->notify(new RestitutionCompleted("Objet {$i}", '/citoyen/objets-restitues'));
    }
    receiveMessage($this->declaration, ['sender_name' => 'Moussa Traoré', 'message' => "C'est peut-être le mien"]);

    $response = $this->actingAs($this->citizen)->get('/citoyen/boite-de-reception')
        ->assertSee('Moussa Traoré — Samsung trouvé')
        ->assertSee('Ancien objet');   // plus de limite à 10 comme dans la cloche

    expect(substr_count($response->getContent(), 'data-notification='))->toBe(13)
        ->and(strpos($response->getContent(), 'Moussa Traoré'))->toBeLessThan(strpos($response->getContent(), 'Ancien objet'));
});

test('onglets Notifications et Messages', function () {
    $this->citizen->notify(new RestitutionCompleted('Téléphone rendu', '/citoyen/objets-restitues'));
    receiveMessage($this->declaration, ['sender_name' => 'Moussa Traoré']);

    // (la cloche liste aussi les notifications : on compte les éléments de la boîte)
    $this->actingAs($this->citizen)->get('/citoyen/boite-de-reception?onglet=notifications')
        ->assertSee('data-notification=', false)->assertDontSee('data-message=', false);
    $this->actingAs($this->citizen)->get('/citoyen/boite-de-reception?onglet=messages')
        ->assertSee('Moussa Traoré — Samsung trouvé')->assertDontSee('data-notification=', false);
});

test('un message reçu n\'apparaît qu\'une fois (pas de doublon avec sa notification)', function () {
    receiveMessage($this->declaration, ['sender_name' => 'Moussa Traoré']);

    $html = $this->actingAs($this->citizen)->get('/citoyen/boite-de-reception')->getContent();

    expect(substr_count($html, 'data-message='))->toBe(1)
        ->and(substr_count($html, 'data-notification='))->toBe(0);
});

test('le message se lit dans la boîte, avec de quoi répondre ; jamais ceux des autres', function () {
    $message = receiveMessage($this->declaration, ['sender_name' => 'Moussa Traoré', 'sender_email' => 'moussa@example.com']);
    ContactMessage::factory()->create(['sender_name' => 'Message pour un autre']);

    // La conversation s'ouvre à côté de la liste ; on répond sur GesKa, sans voir l'email de l'autre (section 9)
    $this->actingAs($this->citizen)->get('/citoyen/boite-de-reception?ouvrir=m-'.$message->id)
        ->assertSee('Conversation avec Moussa Traoré')
        ->assertSee('« Samsung trouvé »', false)
        ->assertSee('data-reply-form', false)
        ->assertDontSee('moussa@example.com')
        ->assertDontSee('Message pour un autre');
});

test('le compteur du menu additionne notifications et messages non lus, sans doublon', function () {
    $this->citizen->notify(new RestitutionCompleted('Téléphone rendu', '/citoyen/objets-restitues'));
    receiveMessage($this->declaration);
    receiveMessage($this->declaration);
    ContactMessage::factory()->read()->for($this->declaration)->create();

    $html = $this->actingAs($this->citizen)->get('/citoyen')->getContent();

    expect($html)->toMatch('/data-menu="inbox".*?text-gray-400">3</s');
});

test('lire un message marque aussi sa notification « Nouveau message »', function () {
    $message = receiveMessage($this->declaration);

    $this->actingAs($this->citizen)->from('/citoyen/boite-de-reception')
        ->post(route('citizen.messages.read', $message))
        ->assertRedirect('/citoyen/boite-de-reception');

    expect($message->fresh()->read_at)->not->toBeNull()
        ->and($this->citizen->unreadNotifications()->count())->toBe(0);
});

test('cliquer une notification l\'ouvre dans la boîte, la marque lue, avec « Voir l\'objet »', function () {
    $this->citizen->notify(new RestitutionCompleted('Téléphone rendu', route('citizen.declarations.show', $this->declaration, absolute: false)));
    $notification = $this->citizen->notifications()->sole();
    $opened = route('citizen.inbox', ['ouvrir' => 'n-'.$notification->id]);

    // La cloche ouvre la notification dans la boîte de réception, plus directement l'objet (section 10)
    $this->actingAs($this->citizen)->post(route('notifications.open', $notification->id))->assertRedirect($opened);
    $this->actingAs($this->citizen)->get($opened)
        ->assertSee("Voir l'objet")
        ->assertSee(route('citizen.declarations.show', $this->declaration, absolute: false), false);

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('« Tout marquer comme lu » : notifications et messages', function () {
    $this->citizen->notify(new RestitutionCompleted('Téléphone rendu', '/citoyen/objets-restitues'));
    $message = receiveMessage($this->declaration);

    $this->actingAs($this->citizen)->post(route('notifications.read-all'));

    expect($this->citizen->unreadNotifications()->count())->toBe(0)
        ->and($message->fresh()->read_at)->not->toBeNull();
});

test("impossible de marquer lu le message de quelqu'un d'autre", function () {
    $message = ContactMessage::factory()->create();

    $this->actingAs($this->citizen)->post(route('citizen.messages.read', $message))->assertNotFound();

    expect($message->fresh()->read_at)->toBeNull();
});

test('la cloche et la vue d\'ensemble mènent à la boîte de réception', function () {
    $this->actingAs($this->citizen)->get('/citoyen')
        ->assertSee('Tout voir dans la boîte de réception')
        ->assertSee(route('citizen.inbox'), false);
});

test("l'autorité a la même boîte de réception", function () {
    $authority = User::factory()->authority()->create();
    $seized = Declaration::factory()->found()->for($authority)->create(['is_official' => true]);
    receiveMessage($seized, ['sender_name' => 'Awa']);

    $this->actingAs($authority)->get('/autorite/boite-de-reception')->assertOk()->assertSee('Awa — '.$seized->title);
});
