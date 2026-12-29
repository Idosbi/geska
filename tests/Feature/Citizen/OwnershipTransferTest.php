<?php

use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\TransferStatus;
use App\Models\Declaration;
use App\Models\OwnershipTransfer;
use App\Models\User;
use App\Notifications\OwnershipTransferAnswered;
use App\Notifications\OwnershipTransferOffered;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

/*
| Cession d'un objet C'est à moi : docs/regles-et-parcours.md, section 5 bis.
*/

beforeEach(function () {
    Notification::fake();
    $this->seller = User::factory()->create(['first_name' => 'Moussa', 'last_name' => 'Traoré']);
    $this->buyer = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Ouédraogo', 'email' => 'awa@example.com', 'phone' => '+22670112233']);
    $this->record = Declaration::factory()->mine()->phone()->for($this->seller)->create([
        'title' => 'Tecno Camon', 'identifier' => '490154203237518', 'description' => 'Facture au nom de Moussa Traoré',
    ]);
    $this->record->recordEvent(DeclarationEventType::Declared, $this->seller);
});

function offerTransfer(string $recipient = 'awa@example.com')
{
    return test()->actingAs(test()->seller)->from(route('citizen.declarations.show', test()->record))
        ->post(route('citizen.transfers.store', test()->record), ['recipient' => $recipient]);
}

function acceptTransfer(OwnershipTransfer $transfer, array $data = [])
{
    return test()->actingAs(test()->buyer)->post(route('citizen.transfers.accept', $transfer), $data);
}

describe('proposer une cession', function () {
    test('« J\'ai cédé cet objet » propose la cession ; rien ne change avant l\'acceptation', function () {
        $this->actingAs($this->seller)->get(route('citizen.declarations.show', $this->record))
            ->assertSee('data-transfer', false)
            ->assertSee("J'ai cédé cet objet", false);

        offerTransfer()->assertSessionHasNoErrors()
            ->assertSessionHas('status', "Cession proposée à Awa O. : l'objet passera à son nom dès qu'il aura accepté.");

        $transfer = OwnershipTransfer::sole();
        expect($transfer->status)->toBe(TransferStatus::Pending)
            ->and($transfer->to_user_id)->toBe($this->buyer->id)
            ->and($this->record->fresh()->user_id)->toBe($this->seller->id);
        Notification::assertSentTo($this->buyer, OwnershipTransferOffered::class);

        // En attente : le propriétaire le voit et peut annuler ; pas de deuxième cession
        $this->actingAs($this->seller)->get(route('citizen.declarations.show', $this->record))
            ->assertSee('data-open-transfer', false)
            ->assertSee('Awa O.')
            ->assertDontSee('data-transfer-form', false);
    });

    test('le nouveau détenteur peut être désigné par son numéro de téléphone', function () {
        offerTransfer('70 11 22 33')->assertSessionHasNoErrors();

        expect(OwnershipTransfer::sole()->to_user_id)->toBe($this->buyer->id);
    });

    test('refusée sans compte citoyen correspondant, vers soi-même, ou vers un compte autorité', function (Closure $recipient, string $message) {
        offerTransfer($recipient())->assertSessionHasErrorsIn('transfer', ['recipient' => $message]);

        expect(OwnershipTransfer::count())->toBe(0);
    })->with([
        'inconnu' => [fn () => 'personne@example.com', "Aucun compte citoyen GesKa ne correspond à cet email ou à ce numéro. Demandez à l'acquéreur de créer son compte, puis recommencez."],
        'soi-même' => [fn () => test()->seller->email, 'Indiquez le compte du nouveau détenteur, pas le vôtre.'],
        'autorité' => [fn () => User::factory()->authority()->create()->email, "Aucun compte citoyen GesKa ne correspond à cet email ou à ce numéro. Demandez à l'acquéreur de créer son compte, puis recommencez."],
    ]);

    test('impossible pour un objet déclaré perdu', function () {
        $this->record->forceFill(['status' => DeclarationStatus::Lost])->save();

        offerTransfer()->assertSessionHasErrorsIn('transfer', 'recipient');
        expect(OwnershipTransfer::count())->toBe(0);
    });

    test("la fiche d'un autre compte : introuvable", function () {
        $this->actingAs($this->buyer)->post(route('citizen.transfers.store', $this->record), ['recipient' => $this->seller->email])
            ->assertNotFound();
    });

    test('une seule cession en attente à la fois', function () {
        offerTransfer();
        offerTransfer()->assertSessionHasErrorsIn('transfer', 'recipient');

        expect(OwnershipTransfer::count())->toBe(1);
    });
});

describe('accepter ou refuser', function () {
    beforeEach(function () {
        offerTransfer();
        $this->transfer = OwnershipTransfer::sole();
    });

    test('la page de la cession montre l\'objet et son numéro, jamais la preuve de l\'ancien propriétaire', function () {
        $this->actingAs($this->buyer)->get(route('citizen.transfers.show', $this->transfer))->assertOk()
            ->assertSee('Moussa Traoré vous cède un objet')
            ->assertSee('Tecno Camon')
            ->assertSee('490154203237518')
            ->assertDontSee('Facture au nom de Moussa Traoré')
            ->assertDontSee('exemple-preuve.svg');

        // Seul le compte désigné y accède
        $this->actingAs(User::factory()->create())->get(route('citizen.transfers.show', $this->transfer))->assertNotFound();
        $this->actingAs($this->buyer)->get('/citoyen/c-est-a-moi')->assertSee('data-incoming-transfer', false);
    });

    test('accepter : la fiche passe au nouveau détenteur avec son historique, sans la preuve de l\'ancien', function () {
        acceptTransfer($this->transfer, ['photo' => UploadedFile::fake()->image('recu.jpg'), 'description' => 'Acheté le 12 décembre'])
            ->assertRedirect(route('citizen.declarations.show', $this->record))
            ->assertSessionHas('status', "Cession acceptée : l'objet est maintenant dans votre C'est à moi, avec son historique.");

        $record = $this->record->fresh();
        expect($record->user_id)->toBe($this->buyer->id)
            ->and($record->status)->toBe(DeclarationStatus::Owned)
            ->and($record->description)->toBe('Acheté le 12 décembre')
            ->and($record->photo_path)->not->toBe('declarations/exemple-preuve.svg');
        $transfer = $this->transfer->fresh();
        expect($transfer->status)->toBe(TransferStatus::Accepted)
            ->and($transfer->previous_photo_path)->toBe('declarations/exemple-preuve.svg')
            ->and($transfer->previous_description)->toBe('Facture au nom de Moussa Traoré');
        Notification::assertSentTo($this->seller, OwnershipTransferAnswered::class, fn ($n) => $n->toArray($this->seller)['title'] === 'Cession acceptée');

        // Même fiche, même historique : l'enregistrement d'origine, puis la cession, sans nom
        $this->actingAs($this->buyer)->get(route('citizen.declarations.show', $this->record))->assertOk()
            ->assertSeeInOrder(["Enregistré dans C'est à moi", "Vous l'avez reçu en cession d'un précédent propriétaire"], false)
            ->assertDontSee('Moussa')
            ->assertDontSee('Facture au nom de Moussa Traoré');
        $this->actingAs($this->buyer)->get('/citoyen/c-est-a-moi')->assertSee('Tecno Camon');
    });

    test("l'ancien propriétaire : plus dans C'est à moi, une trace dans « Objets cédés », sans le nom de l'acquéreur", function () {
        acceptTransfer($this->transfer)->assertSessionHasNoErrors();

        $this->actingAs($this->seller)->get('/citoyen/c-est-a-moi')->assertOk()
            ->assertSee('data-given-transfer', false)
            ->assertSee('Objets cédés (1)')
            ->assertSee('490154203237518')
            ->assertDontSee('Awa')
            ->assertDontSee('data-declaration="'.$this->record->id.'"', false); // plus de carte : la fiche n'est plus à lui
        $this->actingAs($this->seller)->get(route('citizen.declarations.show', $this->record))->assertNotFound();
    });

    test('sans preuve jointe, la fiche n\'a simplement plus de photo', function () {
        acceptTransfer($this->transfer)->assertSessionHasNoErrors();

        expect($this->record->fresh()->photo_path)->toBeNull()
            ->and($this->record->fresh()->description)->toBeNull();
    });

    test('refuser : l\'objet reste à son propriétaire, qui est prévenu', function () {
        $this->actingAs($this->buyer)->post(route('citizen.transfers.decline', $this->transfer))
            ->assertRedirect(route('citizen.mine'));

        expect($this->transfer->fresh()->status)->toBe(TransferStatus::Declined)
            ->and($this->record->fresh()->user_id)->toBe($this->seller->id);
        Notification::assertSentTo($this->seller, OwnershipTransferAnswered::class, fn ($n) => $n->toArray($this->seller)['title'] === 'Cession refusée');
    });

    test('annulée par le propriétaire : plus acceptable', function () {
        $this->actingAs($this->seller)->post(route('citizen.transfers.cancel', $this->transfer))->assertSessionHasNoErrors();

        acceptTransfer($this->transfer)->assertSessionHasErrorsIn('acceptTransfer', 'transfer');
        expect($this->record->fresh()->user_id)->toBe($this->seller->id);
    });

    test('expirée après 7 jours sans réponse', function () {
        $this->travel(8)->days();

        acceptTransfer($this->transfer)->assertSessionHasErrorsIn('acceptTransfer', ['transfer' => 'Cette cession a expiré : le propriétaire peut vous la proposer à nouveau.']);
        expect($this->record->fresh()->user_id)->toBe($this->seller->id);
        // Le propriétaire peut en proposer une nouvelle
        offerTransfer()->assertSessionHasNoErrors();
    });

    test('déclaré perdu entre-temps : la cession est refusée', function () {
        $this->record->forceFill(['status' => DeclarationStatus::Lost])->save();

        acceptTransfer($this->transfer)->assertSessionHasErrorsIn('acceptTransfer', 'transfer');
        expect($this->record->fresh()->user_id)->toBe($this->seller->id);
    });

    test('un autre compte ne peut ni accepter ni refuser', function () {
        $this->actingAs(User::factory()->create())->post(route('citizen.transfers.accept', $this->transfer))->assertNotFound();
        $this->actingAs(User::factory()->create())->post(route('citizen.transfers.decline', $this->transfer))->assertNotFound();
        $this->actingAs($this->buyer)->post(route('citizen.transfers.cancel', $this->transfer))->assertNotFound();
    });
});

describe('après la cession', function () {
    beforeEach(function () {
        // Avant la cession, l'ancien propriétaire avait perdu l'objet et l'avait récupéré auprès d'Issa
        $finder = User::factory()->create(['first_name' => 'Issa', 'last_name' => 'Sawadogo']);
        $this->oldLoss = Declaration::factory()->lost()->phone()->for($this->seller)->create([
            'identifier' => '490154203237518', 'status' => DeclarationStatus::Found, 'location' => 'Gare routière',
        ]);
        $this->oldLoss->mineDeclaration()->associate($this->record)->save();
        $this->oldLoss->recordEvent(DeclarationEventType::RestitutionCompleted, data: ['with' => $finder->name]);

        offerTransfer();
        acceptTransfer(OwnershipTransfer::sole());
    });

    test("le nouveau détenteur voit l'historique des anciennes pertes, sans aucun nom", function () {
        $this->actingAs($this->buyer)->get(route('citizen.declarations.show', $this->record))
            ->assertSee('Restitution terminée')
            ->assertDontSee('Issa Sawadogo');
    });

    test("l'équipe voit toute la chaîne, avec les noms", function () {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.declarations.show', $this->record))->assertOk()
            ->assertSee('data-ownership-chain', false)
            ->assertSee('Moussa Traoré → Awa Ouédraogo')
            ->assertSee("Preuve de l'ancien propriétaire", false)
            ->assertSee('Cédé par Moussa Traoré à Awa Ouédraogo');
    });

    test("« Je l'ai perdu » crée une perte au nouveau détenteur, sans rouvrir celle de l'ancien", function () {
        $this->actingAs($this->buyer)->post(route('citizen.declarations.lose-again', $this->record), [
            'event_date' => now()->toDateString(), 'city' => 'Ouagadougou', 'location' => 'Marché',
        ])->assertSessionHasNoErrors();

        expect($this->oldLoss->fresh()->status)->toBe(DeclarationStatus::Found)
            ->and($this->record->lossDeclarations()->where('user_id', $this->buyer->id)->sole()->status)->toBe(DeclarationStatus::Searching);
    });

    test("la perte de l'ancien propriétaire ne mène plus à la fiche, et retourne dans ses pertes clôturées", function () {
        $this->actingAs($this->seller)->get(route('citizen.declarations.show', $this->oldLoss))->assertOk()
            ->assertDontSee("Voir la fiche C'est à moi", false);
        $this->actingAs($this->seller)->get('/citoyen/objets-perdus')->assertSee('data-closed="1"', false);
    });

    test('la vérification du numéro : « vous appartient » pour le nouveau détenteur, propriétaires précédents pour l\'autorité', function () {
        $this->actingAs($this->buyer)->get('/verifier?category=phone&identifier=490154203237518')
            ->assertSee('data-verification="owner"', false);
        $this->actingAs($this->seller)->get('/verifier?category=phone&identifier=490154203237518')
            ->assertSee('data-verification="owned_by_other"', false);
        $this->actingAs(User::factory()->authority()->create())->get('/verifier?category=phone&identifier=490154203237518')
            ->assertSee('data-previous-owners', false)
            ->assertSee('Moussa Traoré — cédé à Awa Ouédraogo');
    });
});

test('un acheteur qui enregistre un numéro déjà pris est invité à demander la cession', function () {
    $this->actingAs($this->buyer)->post(route('citizen.declare.store'), [
        'type' => 'mine', 'category' => 'phone', 'brand' => 'Tecno', 'model' => 'Camon', 'identifier' => '490154203237518',
        'photo' => UploadedFile::fake()->image('recu.jpg'),
    ])->assertSessionHasErrors(['identifier' => "Ce numéro est déjà enregistré comme la propriété d'un autre utilisateur. Vérifiez votre numéro. Si vous avez acheté cet appareil, demandez au vendeur de vous le céder depuis GesKa (« J'ai cédé cet objet » sur sa fiche) ; sinon, adressez-vous à la police ou à la gendarmerie avec votre preuve d'achat."]);

    $this->actingAs($this->buyer)->get(route('citizen.declare', ['type' => 'mine']))->assertSee('data-ask-transfer', false);
});
