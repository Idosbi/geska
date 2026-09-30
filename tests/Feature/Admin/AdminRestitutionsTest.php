<?php

use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\RestitutionStatus;
use App\Models\Declaration;
use App\Models\DeclarationEvent;
use App\Models\Restitution;
use App\Models\User;
use App\Notifications\RestitutionModerated;
use Illuminate\Support\Facades\Notification;

/*
| Admin : restitutions bloquées — annuler ou clôturer (docs/regles-et-parcours.md, section 14).
*/

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->owner = User::factory()->create();
    $this->finder = User::factory()->create();
});

/** Restitution en attente lancée il y a $days jours ; le propriétaire a confirmé, pas le trouveur */
function pendingRestitution(int $days, array $lostAttributes = []): Restitution
{
    $lost = Declaration::factory()->lost()->phone()->for(test()->owner)->create(['status' => DeclarationStatus::InProgress, 'identifier' => '356938035643809', ...$lostAttributes]);
    $found = Declaration::factory()->found()->phone()->for(test()->finder)->create(['status' => DeclarationStatus::InProgress, 'identifier' => '356938035643809']);

    $restitution = new Restitution;
    $restitution->forceFill([
        'lost_declaration_id' => $lost->id,
        'found_declaration_id' => $found->id,
        'initiated_by' => test()->owner->id,
        'status' => RestitutionStatus::Pending,
        'lost_confirmed_at' => now()->subDays($days - 1),
        'created_at' => now()->subDays($days),
    ])->save();

    return $restitution;
}

test('onglet « Bloquées » : seulement 14 jours et plus ; « Toutes » : toutes les restitutions en cours', function () {
    $stale = pendingRestitution(20);
    $recent = pendingRestitution(3);

    $html = $this->actingAs($this->admin)->get('/admin/restitutions')->assertOk()->getContent();
    expect($html)->toContain('data-restitution="'.$stale->id.'"')
        ->and($html)->not->toContain('data-restitution="'.$recent->id.'"')
        ->and($html)->toContain('Clôturer la restitution');

    $this->actingAs($this->admin)->get('/admin/restitutions?onglet=toutes')
        ->assertSee('data-restitution="'.$recent->id.'"', false)
        ->assertSee('Intervention possible dans 11 jours');
});

test('compteurs : menu et « À traiter »', function () {
    pendingRestitution(20);
    pendingRestitution(3);

    $html = $this->actingAs($this->admin)->get('/admin')->getContent();

    expect($html)->toContain('data-count="restitutions">1<')
        ->and($html)->toMatch('/data-menu="restitutions".*?text-gray-400">1</s');
});

test('clôturer : restitution terminée, objet de retour dans C\'est à moi, historique et motif aux deux parties', function () {
    $restitution = pendingRestitution(20, ['photo_path' => 'declarations/x.jpg']);

    $this->actingAs($this->admin)->post(route('admin.restitutions.close', $restitution), ['reason' => 'Remise confirmée par téléphone.'])
        ->assertSessionHasNoErrors()->assertSessionHas('status');

    $lost = $restitution->lostDeclaration->fresh();
    expect($restitution->fresh()->status)->toBe(RestitutionStatus::Completed)
        ->and($lost->status)->toBe(DeclarationStatus::Returned)
        ->and($restitution->foundDeclaration->fresh()->status)->toBe(DeclarationStatus::Returned)
        ->and($lost->mineDeclaration?->type)->toBe(DeclarationType::Mine);

    $event = DeclarationEvent::where('type', DeclarationEventType::RestitutionClosedByAdmin)->where('declaration_id', $lost->id)->sole();
    expect($event->label())->toBe("Restitution clôturée par l'équipe GesKa — motif : Remise confirmée par téléphone.");
    Notification::assertSentTo([$this->owner, $this->finder], RestitutionModerated::class, fn ($n) => $n->action === 'closed');
});

test('annuler : la perte repart en recherche, l\'objet trouvé redevient disponible', function () {
    $restitution = pendingRestitution(20);
    $lost = $restitution->lostDeclaration;
    $found = $restitution->foundDeclaration;

    $this->actingAs($this->admin)->post(route('admin.restitutions.cancel', $restitution), ['reason' => 'Le trouveur ne répond plus.'])
        ->assertSessionHasNoErrors();

    expect(Restitution::find($restitution->id))->toBeNull()
        ->and($lost->fresh()->status)->toBe(DeclarationStatus::Searching)
        ->and($found->fresh()->status)->toBe(DeclarationStatus::Found)
        ->and(DeclarationEvent::where('type', DeclarationEventType::RestitutionCancelled)->count())->toBe(2);
    Notification::assertSentTo($this->owner, RestitutionModerated::class,
        fn ($n) => $n->action === 'cancelled' && $n->link === route('citizen.declarations.show', $lost, absolute: false));

    // La perte peut de nouveau être rapprochée et restituée
    $this->actingAs($this->owner)->get(route('citizen.declarations.show', $lost))->assertSee('data-matches="1"', false);
});

test('motif obligatoire ; une restitution déjà terminée ne se modifie plus', function () {
    $restitution = pendingRestitution(20);

    $this->actingAs($this->admin)->post(route('admin.restitutions.cancel', $restitution), ['reason' => 'court'])
        ->assertSessionHasErrorsIn('moderate', 'reason');
    expect($restitution->fresh()->status)->toBe(RestitutionStatus::Pending);

    $this->actingAs($this->admin)->post(route('admin.restitutions.close', $restitution), ['reason' => 'Une raison valable.']);
    $this->actingAs($this->admin)->post(route('admin.restitutions.cancel', $restitution), ['reason' => 'Une autre raison.'])
        ->assertSessionHasErrors('restitution');
});

test('réservé à l\'admin', function () {
    $restitution = pendingRestitution(20);

    $this->actingAs($this->owner)->get('/admin/restitutions')->assertForbidden();
    $this->actingAs($this->owner)->post(route('admin.restitutions.close', $restitution), ['reason' => 'Je clôture moi-même.'])->assertForbidden();
});
