<?php

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

/*
| Cloche de notifications : docs/regles-et-parcours.md, section 10.
*/

function notify(User $user, string $title, string $link = '/citoyen/messages'): DatabaseNotification
{
    return $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'test',
        'data' => ['title' => $title, 'message' => 'Détail', 'link' => $link],
    ]);
}

beforeEach(function () {
    $this->citizen = User::factory()->create();
});

test('le badge de la cloche compte les notifications non lues', function () {
    notify($this->citizen, 'Un');
    notify($this->citizen, 'Deux')->markAsRead();
    notify($this->citizen, 'Trois');

    $this->actingAs($this->citizen)->get('/citoyen')
        ->assertSee('Un')->assertSee('Deux')->assertSee('Trois')
        ->assertSeeInOrder(['data-unread', '2'], false);
});

test('ouvrir une notification l\'affiche dans la boîte de réception et la marque comme lue', function () {
    $notification = notify($this->citizen, 'Message reçu', '/citoyen/objets-trouves');
    $opened = route('citizen.inbox', ['ouvrir' => 'n-'.$notification->id]);

    $this->actingAs($this->citizen)->post(route('notifications.open', $notification->id))->assertRedirect($opened);
    $this->actingAs($this->citizen)->get($opened)->assertSee('/citoyen/objets-trouves', false);

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test("on ne peut pas ouvrir la notification de quelqu'un d'autre", function () {
    $notification = notify(User::factory()->create(), 'Privée');

    $this->actingAs($this->citizen)->post(route('notifications.open', $notification->id))->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

test('tout marquer lu', function () {
    notify($this->citizen, 'Un');
    notify($this->citizen, 'Deux');
    $other = notify(User::factory()->create(), 'Autre compte');

    $this->actingAs($this->citizen)->from('/citoyen')->post(route('notifications.read-all'))->assertRedirect('/citoyen');

    expect($this->citizen->unreadNotifications()->count())->toBe(0)
        ->and($other->fresh()->read_at)->toBeNull();
});
