<?php

use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\User;
use App\Notifications\ObjectConsulted;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Notification;

/*
| Fiche consultée après vérification du numéro, et notification « Votre objet a
| été consulté » (docs/regles-et-parcours.md, sections 8 et 9).
*/

beforeEach(function () {
    Notification::fake();
    $this->owner = User::factory()->create([
        'first_name' => 'Moussa', 'last_name' => 'Traoré', 'phone' => '+22670998877', 'email' => 'moussa@example.com',
    ]);
    $this->loss = Declaration::factory()->lost()->phone()->for($this->owner)->create(['identifier' => '356938035643809', 'title' => 'Tecno Spark 10']);
    $this->buyer = User::factory()->create(['first_name' => 'Issa', 'last_name' => 'Sawadogo']);
});

function verifyAs(User $user, string $identifier = '356938035643809', string $page = '/verifier')
{
    return test()->actingAs($user)->get($page.'?category=phone&identifier='.$identifier);
}

test("après une vérification positive, le citoyen peut consulter la fiche", function () {
    verifyAs($this->buyer)->assertSee(route('consult', $this->loss), false)->assertSee('Consulter la fiche');

    $this->actingAs($this->buyer)->get(route('consult', $this->loss))->assertOk()
        ->assertSee('Tecno Spark 10')
        ->assertSee('Moussa Traoré')               // nom du déclarant : oui
        ->assertDontSee('+22670998877')            // téléphone : jamais
        ->assertDontSee('moussa@example.com')      // email : jamais
        ->assertDontSeeText('356938035643809');    // numéro : déjà connu du consultant, pas réaffiché
});

test('le déclarant est prévenu, sans savoir qui a consulté, avec un lien vers son objet', function () {
    verifyAs($this->buyer);
    $this->actingAs($this->buyer)->get(route('consult', $this->loss));

    Notification::assertSentTo($this->owner, ObjectConsulted::class, function (ObjectConsulted $n) {
        $data = $n->toArray($this->owner);

        return $data['title'] === 'Votre objet a été consulté'
            && $data['link'] === route('citizen.declarations.show', $this->loss, absolute: false)
            && ! str_contains($data['message'], 'Issa')
            && ! str_contains($data['message'], 'Sawadogo');
    });
});

test('au plus une notification par 24 h pour un même consultant', function () {
    verifyAs($this->buyer);
    $this->actingAs($this->buyer)->get(route('consult', $this->loss));
    $this->actingAs($this->buyer)->get(route('consult', $this->loss));
    Notification::assertSentToTimes($this->owner, ObjectConsulted::class, 1);

    $this->travel(25)->hours();
    $this->actingAs($this->buyer)->get(route('consult', $this->loss));
    Notification::assertSentToTimes($this->owner, ObjectConsulted::class, 2);

    // Un autre consultant : prévenu tout de suite
    $other = User::factory()->create();
    verifyAs($other);
    $this->actingAs($other)->get(route('consult', $this->loss));
    Notification::assertSentToTimes($this->owner, ObjectConsulted::class, 3);
});

test('impossible sans avoir vérifié le numéro exact (on ne devine pas l\'adresse)', function () {
    $this->actingAs($this->buyer)->get(route('consult', $this->loss))->assertForbidden();

    verifyAs($this->buyer, '35693803564380'); // fragment : objet inconnu
    $this->actingAs($this->buyer)->get(route('consult', $this->loss))->assertForbidden();

    Notification::assertNothingSent();
});

test('un visiteur est invité à se connecter ; la fiche exige un compte', function () {
    $this->get('/verifier?category=phone&identifier=356938035643809')
        ->assertSee('pour consulter la fiche de l', false)
        ->assertDontSee(route('consult', $this->loss), false);
    $this->get(route('consult', $this->loss))->assertRedirect(route('login'));
});

test("l'autorité voit déjà tout : pas de fiche, pas de notification", function () {
    $authority = User::factory()->authority()->create();

    verifyAs($authority)->assertDontSee(route('consult', $this->loss), false);
    $this->actingAs($authority)->get(route('consult', $this->loss))->assertForbidden();

    Notification::assertNothingSent();
});

test('sa propre fiche C\'est à moi : ni lien ni notification', function () {
    $record = Declaration::factory()->mine()->phone()->for($this->buyer)->create(['identifier' => '490154203237518']);

    verifyAs($this->buyer, '490154203237518', '/citoyen')->assertSee('Cet objet vous appartient')->assertDontSee(route('consult', $record), false);
    $this->actingAs($this->buyer)->get(route('consult', $record))->assertForbidden();
});

test('depuis la vue d\'ensemble citoyenne aussi, et « Contacter » marche même pour une fiche C\'est à moi', function () {
    $record = Declaration::factory()->mine()->phone()->for($this->owner)->create(['identifier' => '490154203237518']);

    verifyAs($this->buyer, '490154203237518', '/citoyen')->assertSee(route('consult', $record), false);
    $this->actingAs($this->buyer)->get(route('consult', $record))->assertOk()->assertSee("Ne l'achetez pas", false);

    $this->actingAs($this->buyer)->from(route('consult', $record))
        ->post(route('browse.contact', $record), ['message' => 'On me le propose au marché de Rood Woko.'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('consult', $record));
    expect(ContactMessage::sole()->declaration_id)->toBe($record->id);

    // Sans vérification, une fiche C'est à moi reste impossible à contacter
    $this->actingAs(User::factory()->create())->post(route('browse.contact', $record), ['message' => 'Message sans vérification'])
        ->assertNotFound();
});

test('la notification apparaît dans la boîte de réception du déclarant', function () {
    // Notifications simulées dans ce fichier : on l'enregistre par le vrai canal "database"
    $notification = new ObjectConsulted($this->loss, now());
    $notification->id = (string) Str::uuid();
    (new DatabaseChannel)->send($this->owner, $notification);

    $this->actingAs($this->owner)->get('/citoyen/boite-de-reception?onglet=notifications')
        ->assertSee('Votre objet a été consulté')
        ->assertSee('Tecno Spark 10');
});
