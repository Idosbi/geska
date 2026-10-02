<?php

use App\Enums\Category;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\IdDocumentType;
use App\Enums\NotifyChannel;
use App\Models\Declaration;
use App\Models\User;
use App\Notifications\MatchFound;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
| Nouvelle déclaration : docs/regles-et-parcours.md, sections 3 à 6.
*/

beforeEach(function () {
    Storage::fake('public');
    Notification::fake();
    $this->citizen = User::factory()->create(['city' => 'Koudougou']);
});

/** Champs valides d'une perte de téléphone, à surcharger */
function lostPhone(array $overrides = []): array
{
    return [
        'type' => 'lost',
        'category' => 'phone',
        'brand' => 'Apple',
        'model' => 'iPhone 13',
        'identifier' => '356938035643809',
        'description' => 'Coque rouge',
        'event_date' => now()->subDay()->toDateString(),
        'city' => 'Ouagadougou',
        'location' => 'Grand Marché',
        ...$overrides,
    ];
}

function submitDeclaration(array $data)
{
    return test()->actingAs(test()->citizen)->post(route('citizen.declare.store'), $data);
}

describe('affichage du formulaire', function () {
    test('sans type (depuis la Vue d\'ensemble) : choix du type', function () {
        $this->actingAs($this->citizen)->get('/citoyen/declarer')->assertOk()
            ->assertSee('Que souhaitez-vous déclarer ?')
            ->assertDontSee('name="category"', false);
    });

    test("C'est à moi : pas de pièce d'identité, ni date ni lieu", function () {
        $this->actingAs($this->citizen)->get('/citoyen/declarer?type=mine')->assertOk()
            ->assertSee('Preuve de possession (photo)')
            ->assertDontSee('value="id_document"', false)
            ->assertDontSee('name="event_date"', false);
    });

    test('la ville du profil est présélectionnée et les coordonnées ne sont pas demandées', function () {
        $this->actingAs($this->citizen)->get('/citoyen/declarer?type=lost')->assertOk()
            ->assertSee('<option value="Koudougou" selected>', false)
            ->assertSee('Vos coordonnées (nom, téléphone, email) sont reprises de votre compte.')
            ->assertDontSee('name="phone"', false)
            ->assertDontSee('name="email"', false);
    });
});

describe('enregistrement', function () {
    test('une perte de téléphone', function () {
        submitDeclaration(lostPhone(['identifier' => '35693 8035-643809']))
            ->assertRedirect(route('citizen.lost'))
            ->assertSessionHas('status', 'Déclaration enregistrée.');

        $declaration = $this->citizen->declarations()->sole();
        expect($declaration->type)->toBe(DeclarationType::Lost)
            ->and($declaration->status)->toBe(DeclarationStatus::Searching)
            ->and($declaration->identifier)->toBe('356938035643809')
            ->and($declaration->is_official)->toBeFalse();
    });

    test('le statut, l\'auteur et le signalement officiel ne viennent jamais du formulaire', function () {
        $other = User::factory()->create();

        submitDeclaration(lostPhone(['status' => 'returned', 'user_id' => $other->id, 'is_official' => '1']));

        $declaration = Declaration::sole();
        expect($declaration->user_id)->toBe($this->citizen->id)
            ->and($declaration->status)->toBe(DeclarationStatus::Searching)
            ->and($declaration->is_official)->toBeFalse();
    });

    test('la date ne peut pas être dans le futur', function () {
        submitDeclaration(lostPhone(['event_date' => now()->addDay()->toDateString()]))->assertSessionHasErrors('event_date');
    });

    test('un IMEI invalide est refusé avec un message clair', function () {
        submitDeclaration(lostPhone(['identifier' => '12AB']))
            ->assertSessionHasErrors(['identifier' => "L'IMEI ne doit contenir que des chiffres, sans lettre (15 chiffres en général)."]);
    });

    test('le numéro est obligatoire, pour une perte comme pour un objet trouvé', function (array $overrides, string $message) {
        submitDeclaration(lostPhone(['identifier' => '', ...$overrides]))->assertSessionHasErrors(['identifier' => $message]);

        expect(Declaration::count())->toBe(0);
    })->with([
        'téléphone perdu' => [[], "L'IMEI est obligatoire : sans lui, l'objet ne peut être ni vérifié ni rapproché."],
        'téléphone trouvé' => [['type' => 'found'], "L'IMEI est obligatoire : sans lui, l'objet ne peut être ni vérifié ni rapproché."],
        'ordinateur trouvé' => [['type' => 'found', 'category' => 'computer'], "L'adresse MAC est obligatoire : sans elle, l'objet ne peut être ni vérifié ni rapproché."],
    ]);

    test('le formulaire marque le numéro obligatoire, jamais « optionnel »', function (string $type) {
        $html = $this->actingAs($this->citizen)->get('/citoyen/declarer?type='.$type)->assertOk()->getContent();

        expect($html)->toMatch('/<input id="identifier"[^>]*\srequired/')
            ->and(substr_count($html, '(optionnel)'))->toBe($type === 'mine' ? 0 : ($type === 'found' ? 2 : 1)); // modèle (trouvé), photo
    })->with(['lost', 'found', 'mine']);

    test('une photo est enregistrée sur le disque public', function () {
        submitDeclaration(lostPhone(['photo' => UploadedFile::fake()->image('objet.jpg')]))->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists(Declaration::sole()->photo_path);
    });

    test('photo : 2 Mo maximum, image uniquement', function (UploadedFile $file) {
        submitDeclaration(lostPhone(['photo' => $file]))->assertSessionHasErrors('photo');
    })->with([
        'trop lourde' => fn () => UploadedFile::fake()->image('grosse.jpg')->size(3000),
        'pas une image' => fn () => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
    ]);

    test('une seule perte en cours par objet', function () {
        submitDeclaration(lostPhone())->assertSessionHasNoErrors();

        submitDeclaration(lostPhone(['model' => 'iPhone 13 Pro']))
            ->assertSessionHasErrors(['identifier' => 'Vous avez déjà une déclaration de perte en cours pour cet objet.']);
    });
});

describe("pièce d'identité", function () {
    test('seulement le type de pièce et le numéro ; le titre est le type de pièce', function () {
        submitDeclaration([
            'type' => 'found',
            'category' => 'id_document',
            'id_document_type' => 'cnib',
            'identifier' => 'b123 456-789',
            'event_date' => now()->toDateString(),
            'city' => 'Ouagadougou',
            'location' => 'Commissariat central',
        ])->assertSessionHasNoErrors()->assertRedirect(route('citizen.found'));

        $declaration = Declaration::sole();
        expect($declaration->category)->toBe(Category::IdDocument)
            ->and($declaration->id_document_type)->toBe(IdDocumentType::Cnib)
            ->and($declaration->title)->toBe('CNIB')
            ->and($declaration->identifier)->toBe('B123456789');
    });

    test('ni nom, ni description, ni photo', function () {
        submitDeclaration(lostPhone([
            'category' => 'id_document',
            'id_document_type' => 'passport',
            'identifier' => 'A1234567',
            'photo' => UploadedFile::fake()->image('piece.jpg'),
        ]))->assertSessionHasErrors(['brand', 'model', 'description', 'photo']);
    });

    test('CNIB : 9 à 15 caractères', function () {
        submitDeclaration(lostPhone(['category' => 'id_document', 'id_document_type' => 'cnib', 'identifier' => 'B1234567', 'brand' => null, 'model' => null, 'description' => null]))
            ->assertSessionHasErrors(['identifier' => 'Le numéro de CNIB doit contenir entre 9 et 15 caractères.']);
    });

    test("jamais C'est à moi", function () {
        submitDeclaration([
            'type' => 'mine', 'category' => 'id_document', 'id_document_type' => 'cnib', 'identifier' => 'B123456789',
        ])->assertSessionHasErrors(['category' => "Une pièce d'identité ne peut être déclarée que perdue ou trouvée."]);
    });
});

describe("C'est à moi", function () {
    test('numéro et photo de preuve obligatoires', function () {
        submitDeclaration(['type' => 'mine', 'category' => 'phone', 'brand' => 'Tecno', 'model' => 'Spark 10'])
            ->assertSessionHasErrors(['identifier', 'photo']);
    });

    test('ni date ni lieu', function () {
        submitDeclaration([
            'type' => 'mine', 'category' => 'phone', 'brand' => 'Tecno', 'model' => 'Spark 10', 'identifier' => '356938035643809',
            'photo' => UploadedFile::fake()->image('facture.jpg'), 'city' => 'Ouagadougou',
        ])->assertSessionHasErrors('city');
    });

    test('fiche enregistrée comme "à moi"', function () {
        submitDeclaration([
            'type' => 'mine', 'category' => 'phone', 'brand' => 'Tecno', 'model' => 'Spark 10', 'identifier' => '356938035643809',
            'photo' => UploadedFile::fake()->image('facture.jpg'),
        ])->assertSessionHasNoErrors()->assertRedirect(route('citizen.mine'));

        expect(Declaration::sole()->status)->toBe(DeclarationStatus::Owned);
    });
});

describe("perte d'un objet enregistré dans C'est à moi", function () {
    beforeEach(function () {
        Storage::disk('public')->put('declarations/facture.jpg', 'photo');
        $this->record = Declaration::factory()->mine()->phone()->for($this->citizen)->create([
            'title' => 'Tecno Camon', 'identifier' => '490154203237518', 'photo_path' => 'declarations/facture.jpg',
        ]);
    });

    test('le bouton "Je l\'ai perdu" ouvre le formulaire pré-rempli', function () {
        $this->actingAs($this->citizen)->get(route('citizen.declare', ['type' => 'lost', 'from_mine' => $this->record->id, 'from' => 'mine']))
            ->assertOk()
            ->assertSee("Informations reprises de « Tecno Camon » (C'est à moi)", false)
            ->assertSee('value="490154203237518"', false);
    });

    test('la perte reprend numéro et photo de la fiche, qui passe "Perdu"', function () {
        submitDeclaration(lostPhone(['identifier' => '000', 'from_mine_id' => $this->record->id]))
            ->assertSessionHasNoErrors();

        $loss = $this->citizen->declarations()->ofType(DeclarationType::Lost)->sole();
        expect($loss->identifier)->toBe('490154203237518')          // celui de la fiche, pas celui envoyé
            ->and($loss->photo_path)->toBe('declarations/facture.jpg')
            ->and($loss->mine_declaration_id)->toBe($this->record->id)
            ->and($this->record->fresh()->status)->toBe(DeclarationStatus::Lost);
    });

    test('même sans le bouton, une perte au même numéro est rattachée à la fiche', function () {
        submitDeclaration(lostPhone(['identifier' => '490154203237518']))->assertSessionHasNoErrors();

        expect($this->citizen->declarations()->ofType(DeclarationType::Lost)->sole()->mine_declaration_id)->toBe($this->record->id)
            ->and($this->record->fresh()->status)->toBe(DeclarationStatus::Lost);
    });

    test("impossible depuis la fiche de quelqu'un d'autre", function () {
        $othersRecord = Declaration::factory()->mine()->create();

        submitDeclaration(lostPhone(['from_mine_id' => $othersRecord->id]))->assertSessionHasErrors('from_mine_id');
    });

    test('la suggestion par numéro ne cherche que parmi mes fiches', function () {
        Declaration::factory()->mine()->phone()->create(['identifier' => '111111111111111']);
        $url = fn (string $id) => route('citizen.declare.lookup-mine', ['category' => 'phone', 'identifier' => $id]);

        $this->actingAs($this->citizen)->getJson($url('4901 5420 3237 518'))
            ->assertJson(['match' => ['id' => $this->record->id, 'title' => 'Tecno Camon']]);
        $this->actingAs($this->citizen)->getJson($url('111111111111111'))->assertJson(['match' => null]);
    });

    test('la fiche propose "Je l\'ai perdu", puis quitte C\'est à moi ; sa page affiche "Objet perdu"', function () {
        $loseAgain = route('citizen.declarations.lose-again', $this->record);
        $show = route('citizen.declarations.show', $this->record);
        $this->actingAs($this->citizen)->get($show)->assertSee($loseAgain, false);

        submitDeclaration(lostPhone(['from_mine_id' => $this->record->id]));
        $loss = $this->record->lossDeclarations()->sole();
        $this->actingAs($this->citizen)->get('/citoyen/c-est-a-moi')
            ->assertDontSee('Tecno Camon')
            ->assertDontSee('data-lost-record', false);
        $this->actingAs($this->citizen)->get($show)
            ->assertDontSee($loseAgain, false)
            ->assertSee('voir la déclaration de perte')
            ->assertSee(route('citizen.declarations.show', $loss), false);
    });
});

describe('rapprochement dans les deux sens', function () {
    test("un objet trouvé prévient le propriétaire d'une perte au même numéro", function () {
        $owner = User::factory()->create();
        $lost = Declaration::factory()->lost()->phone()->for($owner)->create(['identifier' => '356938035643809']);

        submitDeclaration(['type' => 'found', 'category' => 'phone', 'brand' => 'Samsung', 'identifier' => '356938035643809',
            'description' => 'Trouvé au marché', 'event_date' => now()->toDateString(), 'city' => 'Ouagadougou', 'location' => 'Marché']);

        Notification::assertSentTo($owner, MatchFound::class, fn (MatchFound $n) => $n->lost->is($lost));
    });

    test("une perte déclarée APRÈS l'objet trouvé est aussi rapprochée (cas des pièces saisies par la police)", function () {
        $police = User::factory()->authority()->create();
        Declaration::factory()->found()->idDocument(IdDocumentType::Cnib)->for($police)->create(['identifier' => 'B123456789', 'is_official' => true]);

        submitDeclaration(['type' => 'lost', 'category' => 'id_document', 'id_document_type' => 'cnib', 'identifier' => 'B123456789',
            'event_date' => now()->toDateString(), 'city' => 'Ouagadougou', 'location' => 'Gare']);

        Notification::assertSentTo($this->citizen, MatchFound::class);
    });

    test("pièce d'identité : un autre type de pièce au même numéro ne correspond pas", function () {
        $owner = User::factory()->create();
        Declaration::factory()->lost()->idDocument(IdDocumentType::Passport)->for($owner)->create(['identifier' => 'B123456789']);

        submitDeclaration(['type' => 'found', 'category' => 'id_document', 'id_document_type' => 'cnib', 'identifier' => 'B123456789',
            'event_date' => now()->toDateString(), 'city' => 'Ouagadougou', 'location' => 'Gare']);

        Notification::assertNothingSentTo($owner);
    });

    test('ancienne perte sans numéro : encore rapprochée sur le nom de l\'objet', function () {
        $owner = User::factory()->create();
        Declaration::factory()->lost()->phone()->for($owner)->create(['title' => 'Tecno Spark 10 bleu', 'identifier' => null]);

        submitDeclaration(['type' => 'found', 'category' => 'phone', 'brand' => 'tecno', 'model' => 'spark 10', 'identifier' => '356938035643809', 'description' => 'x',
            'event_date' => now()->toDateString(), 'city' => 'Ouagadougou', 'location' => 'Marché']);

        Notification::assertSentTo($owner, MatchFound::class);
    });

    test('deux numéros différents ne correspondent pas, même avec le même nom', function () {
        $owner = User::factory()->create();
        Declaration::factory()->lost()->phone()->for($owner)->create(['title' => 'iPhone 13', 'identifier' => '111111111111111']);

        submitDeclaration(['type' => 'found', 'category' => 'phone', 'brand' => 'Apple', 'model' => 'iPhone 13', 'identifier' => '222222222222222', 'description' => 'x',
            'event_date' => now()->toDateString(), 'city' => 'Ouagadougou', 'location' => 'Marché']);

        Notification::assertNothingSentTo($owner);
    });

    test('une correspondance écartée n\'est plus proposée', function () {
        $owner = User::factory()->create();
        $lost = Declaration::factory()->lost()->phone()->for($owner)->create(['identifier' => '356938035643809']);
        $found = Declaration::factory()->found()->phone()->create(['identifier' => '356938035643809']);
        $lost->dismissedMatches()->attach($found);

        expect(app(\App\Services\MatchFinder::class)->find($found))->toBeEmpty();
    });

    test('canal email : la notification part aussi par email ; WhatsApp : cloche seulement', function () {
        $lost = Declaration::factory()->lost()->create();
        $found = Declaration::factory()->found()->create();

        $byEmail = User::factory()->create(['notify_channel' => NotifyChannel::Email]);
        $byWhatsapp = User::factory()->create(['notify_channel' => NotifyChannel::Whatsapp]);

        expect((new MatchFound($lost, $found))->via($byEmail))->toBe(['database', 'mail'])
            ->and((new MatchFound($lost, $found))->via($byWhatsapp))->toBe(['database']);
    });
});

describe('marque et modèle', function () {
    test('le numéro vient juste après la catégorie, puis marque et modèle', function () {
        $html = $this->actingAs($this->citizen)->get('/citoyen/declarer?type=lost')->getContent();

        $positions = array_map(fn ($name) => strpos($html, 'name="'.$name.'"'), ['category', 'identifier', 'brand', 'model']);
        expect($positions)->toBe(collect($positions)->sort()->values()->all())
            ->and($html)->toContain('<datalist id="brands-phone">')
            ->and($html)->toContain('<option value="Tecno">');
    });

    test('le titre est composé de la marque et du modèle', function () {
        submitDeclaration(lostPhone(['brand' => ' Apple ', 'model' => 'iPhone  14 Pro']))->assertSessionHasNoErrors();

        $declaration = Declaration::sole();
        expect($declaration->brand)->toBe('Apple')
            ->and($declaration->model)->toBe('iPhone  14 Pro')
            ->and($declaration->title)->toBe('Apple iPhone 14 Pro');
    });

    test('modèle obligatoire pour une perte et une fiche, facultatif pour un objet trouvé', function () {
        submitDeclaration(lostPhone(['model' => null]))->assertSessionHasErrors('model');
        submitDeclaration(['type' => 'mine', 'category' => 'phone', 'brand' => 'Tecno', 'identifier' => '356938035643809',
            'photo' => UploadedFile::fake()->image('facture.jpg')])->assertSessionHasErrors('model');

        submitDeclaration(lostPhone(['type' => 'found', 'model' => null]))->assertSessionHasNoErrors();
        expect(Declaration::sole()->title)->toBe('Apple');
    });

    test('la marque est toujours obligatoire', function () {
        submitDeclaration(lostPhone(['type' => 'found', 'brand' => null]))->assertSessionHasErrors('brand');
    });
});
