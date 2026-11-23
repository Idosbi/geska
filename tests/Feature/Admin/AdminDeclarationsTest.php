<?php

use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\IdDocumentType;
use App\Models\Declaration;
use App\Models\DeclarationEvent;
use App\Models\User;
use App\Notifications\DeclarationModerated;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
| Admin : toutes les déclarations — consulter, corriger, supprimer
| (docs/regles-et-parcours.md, section 14).
*/

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->owner = User::factory()->create(['first_name' => 'Moussa', 'last_name' => 'Traoré', 'email' => 'moussa@example.com']);
});

describe('liste', function () {
    test('toutes les déclarations, y compris C\'est à moi et les objets restitués', function () {
        $lost = Declaration::factory()->lost()->for($this->owner)->create(['title' => 'Perte en cours']);
        Declaration::factory()->mine()->create(['title' => 'Fiche privée']);
        Declaration::factory()->found()->create(['title' => 'Objet rendu', 'status' => DeclarationStatus::Returned]);

        $this->actingAs($this->admin)->get('/admin/declarations')->assertOk()
            ->assertSee('data-table', false)
            ->assertSee('Perte en cours')->assertSee('Fiche privée')->assertSee('Objet rendu')
            ->assertSee('Moussa Traoré')
            ->assertSee(route('admin.declarations.show', $lost), false);
    });

    test('filtres : type, statut, numéro, déclarant', function () {
        Declaration::factory()->lost()->phone()->for($this->owner)->create(['title' => 'Tecno de Moussa', 'identifier' => '356938035643809']);
        Declaration::factory()->found()->create(['title' => 'Trouvé ailleurs', 'status' => DeclarationStatus::Returned]);
        Declaration::factory()->mine()->create(['title' => 'Fiche privée']);

        $this->actingAs($this->admin)->get('/admin/declarations?type=mine')->assertSee('Fiche privée')->assertDontSee('Tecno de Moussa');
        $this->actingAs($this->admin)->get('/admin/declarations?status=returned')->assertSee('Trouvé ailleurs')->assertDontSee('Fiche privée');
        $this->actingAs($this->admin)->get('/admin/declarations?q=3569+3803')->assertSee('data-total="1"', false)->assertSee('Tecno de Moussa');
        $this->actingAs($this->admin)->get('/admin/declarations?declarant=moussa%40example')->assertSee('data-total="1"', false);
        $this->actingAs($this->admin)->get('/admin/declarations?declarant=Moussa+Traor')->assertSee('Tecno de Moussa');
    });

    test('réservé à l\'admin', function () {
        $this->actingAs($this->owner)->get('/admin/declarations')->assertNotFound();
        $this->actingAs(User::factory()->authority()->create())->get('/admin/declarations')->assertNotFound();
    });
});

test('page détails : déclarant complet, restitution, historique', function () {
    $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create(['identifier' => '356938035643809']);
    $loss->recordEvent(DeclarationEventType::Declared, $this->owner, $loss->placeData());

    $this->actingAs($this->admin)->get(route('admin.declarations.show', $loss))->assertOk()
        ->assertSee('356938035643809')
        ->assertSee('moussa@example.com')
        ->assertSee('data-history', false)
        ->assertSee('Déclaré perdu')
        ->assertSee(route('admin.declarations.edit', $loss), false);
});

describe('corriger', function () {
    test('marque, modèle, lieu : titre recomposé, historique, déclarant prévenu', function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create([
            'brand' => 'Aple', 'model' => 'iPhone 13', 'title' => 'Aple iPhone 13', 'city' => 'Kaya', 'location' => 'Marché', 'identifier' => '356938035643809',
        ]);

        $this->actingAs($this->admin)->patch(route('admin.declarations.update', $loss), [
            'brand' => 'Apple', 'model' => 'iPhone 13', 'description' => $loss->description,
            'event_date' => $loss->event_date->toDateString(), 'city' => 'Koudougou', 'location' => 'Marché',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.declarations.show', $loss));

        $fresh = $loss->fresh();
        expect($fresh->title)->toBe('Apple iPhone 13')
            ->and($fresh->city)->toBe('Koudougou')
            ->and($fresh->identifier)->toBe('356938035643809');

        $event = DeclarationEvent::where('type', DeclarationEventType::EditedByAdmin)->sole();
        expect($event->data['fields'])->toBe(['marque', 'ville'])
            ->and($event->label())->toBe("Modifié par l'équipe GesKa (marque, ville)");
        Notification::assertSentTo($this->owner, DeclarationModerated::class,
            fn ($n) => $n->action === 'edited' && $n->toArray($this->owner)['link'] === route('citizen.declarations.show', $loss, absolute: false));
    });

    test('le numéro et le type ne se modifient jamais', function () {
        $loss = Declaration::factory()->lost()->phone()->for($this->owner)->create(['identifier' => '356938035643809']);

        $this->actingAs($this->admin)->patch(route('admin.declarations.update', $loss), [
            'brand' => 'Apple', 'model' => 'X', 'event_date' => now()->toDateString(), 'city' => 'Kaya', 'location' => 'Gare',
            'identifier' => '490154203237518', 'type' => 'found',
        ])->assertSessionHasErrors(['identifier', 'type']);

        expect($loss->fresh()->identifier)->toBe('356938035643809');
    });

    test("pièce d'identité : seulement lieu et date ; C'est à moi : ni lieu ni date", function () {
        $cnib = Declaration::factory()->lost()->idDocument(IdDocumentType::Cnib)->for($this->owner)->create();
        $this->actingAs($this->admin)->get(route('admin.declarations.edit', $cnib))->assertDontSee('name="brand"', false)->assertSee('name="city"', false);
        $this->actingAs($this->admin)->patch(route('admin.declarations.update', $cnib), [
            'brand' => 'X', 'event_date' => now()->toDateString(), 'city' => 'Kaya', 'location' => 'Gare',
        ])->assertSessionHasErrors('brand');

        $record = Declaration::factory()->mine()->for($this->owner)->create();
        $this->actingAs($this->admin)->get(route('admin.declarations.edit', $record))->assertSee('name="brand"', false)->assertDontSee('name="city"', false);
    });

    test('remplacer la photo : l\'ancienne est effacée si plus utilisée', function () {
        Storage::fake('public');
        Storage::disk('public')->put('declarations/ancienne.jpg', 'x');
        $record = Declaration::factory()->mine()->for($this->owner)->create(['photo_path' => 'declarations/ancienne.jpg', 'brand' => 'HP', 'model' => 'ProBook']);

        $this->actingAs($this->admin)->patch(route('admin.declarations.update', $record), [
            'brand' => 'HP', 'model' => 'ProBook', 'photo' => UploadedFile::fake()->image('nouvelle.jpg'),
        ])->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing('declarations/ancienne.jpg');
        Storage::disk('public')->assertExists($record->fresh()->photo_path);
    });
});

describe('supprimer', function () {
    test('motif obligatoire, transmis au déclarant', function () {
        $loss = Declaration::factory()->lost()->for($this->owner)->create(['title' => 'Doublon']);

        $this->actingAs($this->admin)->delete(route('admin.declarations.destroy', $loss), ['reason' => 'court'])
            ->assertSessionHasErrorsIn('delete', 'reason');
        expect($loss->fresh())->not->toBeNull();

        $this->actingAs($this->admin)->delete(route('admin.declarations.destroy', $loss), ['reason' => 'Déclaration en double.'])
            ->assertRedirect(route('admin.declarations'));

        expect($loss->fresh()->trashed())->toBeTrue()          // corbeille, restaurable
            ->and($loss->fresh()->deletion_reason)->toBe('Déclaration en double.');
        Notification::assertSentTo($this->owner, DeclarationModerated::class, fn ($n) => $n->action === 'deleted'
            && str_contains($n->toArray($this->owner)['message'], 'Déclaration en double.')
            && $n->toArray($this->owner)['link'] === route('citizen.lost', absolute: false));
    });

    test('impossible pendant une restitution en cours', function () {
        $loss = Declaration::factory()->lost()->for($this->owner)->create(['status' => DeclarationStatus::InProgress]);

        $this->actingAs($this->admin)->get(route('admin.declarations.show', $loss))->assertSee('Suppression impossible pendant la restitution');
        $this->actingAs($this->admin)->delete(route('admin.declarations.destroy', $loss), ['reason' => 'Une raison valable.'])
            ->assertSessionHasErrors('status');
        expect($loss->fresh())->not->toBeNull();
    });
});

test('menu admin : entrée Déclarations', function () {
    $html = $this->actingAs($this->admin)->get('/admin/declarations')->getContent();

    expect($html)->toMatch('/data-menu="declarations"\s+aria-current="page"/');
});
