<?php

use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use App\Notifications\ObjectConsulted;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/*
| Vérification positive : résultat selon la situation et celui qui vérifie,
| « Laisser un message », déclarant prévenu (docs/regles-et-parcours.md, sections 8 et 9).
*/

beforeEach(function () {
    Notification::fake();
    $this->owner = User::factory()->create([
        'first_name' => 'Moussa', 'last_name' => 'Traoré', 'phone' => '+22670998877', 'email' => 'moussa@example.com',
    ]);
    $this->loss = Declaration::factory()->lost()->phone()->for($this->owner)->create(['identifier' => '356938035643809', 'title' => 'Tecno Spark 10', 'city' => 'Koudougou']);
    $this->citizen = User::factory()->create();
});

function verifyNumber(?User $user, string $identifier = '356938035643809', string $page = '/verifier')
{
    if ($user) {
        test()->actingAs($user);
    } elseif (auth()->check()) {
        auth()->logout(); // visiteur : plus personne de connecté
    }

    return test()->get($page.'?category=phone&identifier='.$identifier);
}

describe('ce que voit celui qui vérifie', function () {
    test('objet déclaré perdu : non recommandé, avec « Laisser un message »', function () {
        verifyNumber($this->citizen)
            ->assertSee('Objet non recommandé')
            ->assertSee('Déclaré perdu ou volé à Koudougou')
            ->assertSee('data-leave-message', false)
            ->assertSee(route('declarations.contact', $this->loss), false);
    });

    test("objet déclaré trouvé : quelqu'un l'a trouvé — jamais « non recommandé »", function () {
        $found = Declaration::factory()->found()->phone()->create(['identifier' => '490154203237518', 'city' => 'Kaya']);

        verifyNumber($this->citizen, '490154203237518')
            ->assertSee('data-found', false)
            ->assertSee("Quelqu&#039;un a déclaré avoir trouvé cet objet", false)
            ->assertDontSee('Objet non recommandé')
            ->assertSee(route('declarations.contact', $found), false)
            ->assertSee('Déclarez-le');
    });

    test('utilisateur connecté : nom du déclarant ; visiteur : jamais', function () {
        verifyNumber($this->citizen)->assertSee('data-declarant-name', false)->assertSee('Moussa Traoré');

        verifyNumber(null)
            ->assertSee('Objet non recommandé')
            ->assertSee('data-leave-message', false)
            ->assertDontSee('data-declarant-name', false)
            ->assertDontSee('Moussa')
            ->assertDontSee('+22670998877');
    });

    test('visiteur : message possible avec nom et email, et invitation à se connecter pour déclarer', function () {
        verifyNumber(null)
            ->assertSee('name="sender_email"', false)
            ->assertSee('Connectez-vous pour le déclarer')
            ->assertSee(route('citizen.declare', ['type' => 'found']), false);
    });

    test("autorité : pas de « non recommandé », mais qui l'a déclaré", function () {
        $authority = User::factory()->authority()->create();

        verifyNumber($authority, page: '/autorite')
            ->assertSee('Déclaré perdu par Moussa Traoré')
            ->assertDontSee('Objet non recommandé')
            ->assertDontSee('data-leave-message', false)
            ->assertSee('data-verification-details', false);
    });

    test("fiche C'est à moi d'un autre : non recommandé, message possible", function () {
        $record = Declaration::factory()->mine()->phone()->for($this->owner)->create(['identifier' => '490154203237518']);

        verifyNumber($this->citizen, '490154203237518')
            ->assertSee('Objet non recommandé')
            ->assertSee('propriétaire enregistré')
            ->assertSee(route('declarations.contact', $record), false);
    });

    test('son propre objet : ni message ni notification', function () {
        $record = Declaration::factory()->mine()->phone()->for($this->citizen)->create(['identifier' => '490154203237518']);

        verifyNumber($this->citizen, '490154203237518', '/citoyen')
            ->assertSee('Cet objet vous appartient')
            ->assertDontSee('data-leave-message', false);
        Notification::assertNothingSent();
    });
});

describe('le déclarant est prévenu', function () {
    test('par un utilisateur connecté, sans savoir qui', function () {
        verifyNumber($this->citizen);

        Notification::assertSentTo($this->owner, ObjectConsulted::class, function (ObjectConsulted $n) {
            $data = $n->toArray($this->owner);

            return $data['title'] === "Alerte : votre objet perdu vient d'être vérifié"
                && $data['urgent'] === true
                && str_contains($data['message'], 'par un utilisateur de GesKa')
                && $data['link'] === route('citizen.declarations.show', $this->loss, absolute: false);
        });
    });

    test('par un visiteur non connecté', function () {
        verifyNumber(null);

        Notification::assertSentTo($this->owner, ObjectConsulted::class,
            fn (ObjectConsulted $n) => $n->anonymous && str_contains($n->toArray($this->owner)['message'], 'par un visiteur non connecté'));
    });

    test('au plus une fois par 24 h pour une même personne', function () {
        verifyNumber($this->citizen);
        verifyNumber($this->citizen, page: '/citoyen');
        Notification::assertSentToTimes($this->owner, ObjectConsulted::class, 1);

        verifyNumber(null); // un autre consultant (visiteur)
        verifyNumber(null);
        Notification::assertSentToTimes($this->owner, ObjectConsulted::class, 2);

        $this->travel(25)->hours();
        verifyNumber($this->citizen);
        Notification::assertSentToTimes($this->owner, ObjectConsulted::class, 3);
    });

    test('jamais pour une autorité, ni pour un numéro inconnu ou un fragment', function () {
        verifyNumber(User::factory()->authority()->create(), page: '/autorite');
        verifyNumber($this->citizen, '35693803564380');

        Notification::assertNothingSent();
    });

    test('la notification apparaît dans la boîte de réception', function () {
        $notification = new ObjectConsulted($this->loss, now(), anonymous: true);
        $notification->id = (string) Str::uuid();
        (new DatabaseChannel)->send($this->owner, $notification);

        $this->actingAs($this->owner)->get('/citoyen/boite-de-reception?onglet=notifications')
            ->assertSee('Votre objet a été vérifié')
            ->assertSee('par un visiteur non connecté');
    });
});

describe('laisser un message', function () {
    test('un visiteur écrit au déclarant après avoir vérifié le numéro, même pour une fiche C\'est à moi', function () {
        $record = Declaration::factory()->mine()->phone()->for($this->owner)->create(['identifier' => '490154203237518']);
        verifyNumber(null, '490154203237518');

        $this->post(route('declarations.contact', $record), [
            'sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => 'On me le propose au marché de Rood Woko.',
        ])->assertSessionHasNoErrors();

        expect(ContactMessage::sole()->declaration_id)->toBe($record->id);
        Notification::assertSentTo($this->owner, ContactMessageReceived::class);
    });

    test('sans avoir vérifié le numéro, une fiche C\'est à moi reste injoignable', function () {
        $record = Declaration::factory()->mine()->phone()->for($this->owner)->create(['identifier' => '490154203237518']);

        $this->post(route('declarations.contact', $record), [
            'sender_name' => 'Awa', 'sender_email' => 'awa@example.com', 'message' => 'Message sans vérification.',
        ])->assertNotFound();
    });

    test('une vérification ne profite jamais à un autre compte', function () {
        $record = Declaration::factory()->mine()->phone()->for($this->owner)->create(['identifier' => '490154203237518']);
        verifyNumber($this->citizen, '490154203237518');

        $this->actingAs(User::factory()->create())->post(route('declarations.contact', $record), ['message' => 'Je n\'ai rien vérifié.'])
            ->assertNotFound();
    });

    test('envoi refusé : la fenêtre se rouvre sur la page de vérification', function () {
        $url = '/verifier?category=phone&identifier=356938035643809';
        verifyNumber(null);

        $this->from($url)->followingRedirects()->post(route('declarations.contact', $this->loss), [
            'declaration_id' => $this->loss->id, 'message' => 'court',
        ])->assertSee('messageOpen: true', false);
    });
});

test('la page « fiche de l\'objet » n\'existe plus', function () {
    $this->actingAs($this->citizen)->get('/objets/'.$this->loss->id.'/fiche')->assertNotFound();
});
