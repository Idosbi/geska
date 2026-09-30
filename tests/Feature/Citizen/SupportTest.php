<?php

use App\Enums\DeclarationStatus;
use App\Enums\TestimonialStatus;
use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\Testimonial;
use App\Models\User;

/*
| Mon avis, Aide et support, demande de suppression : docs/regles-et-parcours.md, section 11.
*/

beforeEach(function () {
    $this->citizen = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Ouédraogo', 'email' => 'awa@example.com']);
});

describe('Mon avis', function () {
    test('un avis est publié immédiatement', function () {
        $this->actingAs($this->citizen)->post('/citoyen/mon-avis', ['rating' => 5, 'message' => 'Super service, merci GesKa !'])
            ->assertSessionHas('status');

        $testimonial = Testimonial::sole();
        expect($testimonial->user_id)->toBe($this->citizen->id)
            ->and($testimonial->status)->toBe(TestimonialStatus::Published);
    });

    test('note de 1 à 5 et message de 10 caractères minimum', function () {
        $this->actingAs($this->citizen)->post('/citoyen/mon-avis', ['rating' => 6, 'message' => 'Court'])
            ->assertSessionHasErrors(['rating', 'message']);
    });

    test('le statut ne peut pas être choisi', function () {
        $this->actingAs($this->citizen)->post('/citoyen/mon-avis', ['rating' => 4, 'message' => 'Très bonne plateforme', 'status' => 'hidden']);

        expect(Testimonial::sole()->status)->toBe(TestimonialStatus::Published);
    });

    test('mes avis sont listés avec leur statut', function () {
        Testimonial::factory()->for($this->citizen)->create(['message' => 'Mon avis publié']);
        Testimonial::factory()->for($this->citizen)->create(['message' => 'Mon avis masqué', 'status' => TestimonialStatus::Hidden]);
        Testimonial::factory()->create(['message' => "L'avis d'un autre"]);

        $this->actingAs($this->citizen)->get('/citoyen/mon-avis')->assertOk()
            ->assertSee('Vos avis (2)')
            ->assertSee('Mon avis publié')->assertSee('Publié')
            ->assertSee('Mon avis masqué')->assertSee("Masqué par l'équipe", false)
            ->assertDontSee("L'avis d'un autre", false);
    });
});

describe('Aide et support', function () {
    test('la page affiche la FAQ et le formulaire', function () {
        $this->actingAs($this->citizen)->get('/citoyen/aide')->assertOk()
            ->assertSee('Questions fréquentes')
            ->assertSee("Contacter l'équipe GesKa", false);
    });

    test('le message à l\'équipe reprend le nom et l\'email du compte', function () {
        $this->actingAs($this->citizen)->post('/citoyen/aide', [
            'message' => 'Bonjour, je ne trouve pas comment modifier ma déclaration.',
            'sender_email' => 'pirate@example.com',   // ignoré
        ])->assertSessionHas('status');

        $message = ContactMessage::sole();
        expect($message->declaration_id)->toBeNull()
            ->and($message->sender_id)->toBe($this->citizen->id)
            ->and($message->sender_name)->toBe('Awa Ouédraogo')
            ->and($message->sender_email)->toBe('awa@example.com');
    });

    test('un message à l\'équipe n\'apparaît pas dans mes Messages reçus', function () {
        $this->actingAs($this->citizen)->post('/citoyen/aide', ['message' => 'Question pour l\'équipe GesKa']);

        $this->actingAs($this->citizen)->get('/citoyen/boite-de-reception?onglet=messages')->assertSee('Aucun message reçu pour le moment');
    });
});

describe('demande de suppression du compte', function () {
    test('demande avec le mot de passe, puis annulation', function () {
        $this->actingAs($this->citizen)->post('/citoyen/supprimer-mon-compte', ['password' => 'faux'])
            ->assertSessionHasErrors('password');
        expect($this->citizen->fresh()->deletion_requested_at)->toBeNull();

        $this->actingAs($this->citizen)->post('/citoyen/supprimer-mon-compte', ['password' => 'password'])
            ->assertSessionHas('status');
        expect($this->citizen->fresh()->deletion_requested_at)->not->toBeNull();
        $this->actingAs($this->citizen)->get('/citoyen/supprimer-mon-compte')->assertSee('data-deletion-pending', false);

        $this->actingAs($this->citizen)->delete('/citoyen/supprimer-mon-compte');
        expect($this->citizen->fresh()->deletion_requested_at)->toBeNull();
    });

    test('le compte n\'est pas supprimé tant que l\'équipe n\'a pas validé', function () {
        $this->actingAs($this->citizen)->post('/citoyen/supprimer-mon-compte', ['password' => 'password']);

        expect($this->citizen->fresh())->not->toBeNull();
    });

    test('bloquée pendant une restitution', function () {
        Declaration::factory()->lost()->for($this->citizen)->create()->forceFill(['status' => DeclarationStatus::InProgress])->save();

        $this->actingAs($this->citizen)->get('/citoyen/supprimer-mon-compte')->assertSee('Une restitution est en cours');
        $this->actingAs($this->citizen)->post('/citoyen/supprimer-mon-compte', ['password' => 'password'])
            ->assertSessionHasErrors('password');
        expect($this->citizen->fresh()->deletion_requested_at)->toBeNull();
    });

    test('bloquée avec un objet trouvé pas encore restitué, possible une fois restitué', function () {
        $found = Declaration::factory()->found()->for($this->citizen)->create();

        $this->actingAs($this->citizen)->get('/citoyen/supprimer-mon-compte')
            ->assertSee('data-deletion-blocked', false)
            ->assertSee("un objet trouvé qui n'a pas encore été restitué");

        $found->forceFill(['status' => DeclarationStatus::Returned])->save();
        $this->actingAs($this->citizen)->get('/citoyen/supprimer-mon-compte')
            ->assertDontSee('data-deletion-blocked', false)
            ->assertSee('Demander la suppression');
    });
});
