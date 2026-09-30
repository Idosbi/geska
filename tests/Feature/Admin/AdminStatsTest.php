<?php

use App\Enums\DeclarationStatus;
use App\Enums\IdDocumentType;
use App\Enums\RestitutionStatus;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Models\User;
use App\Support\AdminStats;

/*
| Statistiques de la vue d'ensemble de l'admin (docs/regles-et-parcours.md, section 14).
*/

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function completedRestitution(): Restitution
{
    $restitution = new Restitution;
    $restitution->forceFill([
        'lost_declaration_id' => Declaration::factory()->lost()->create(['status' => DeclarationStatus::Returned])->id,
        'found_declaration_id' => Declaration::factory()->found()->create(['status' => DeclarationStatus::Returned])->id,
        'initiated_by' => User::factory()->create()->id,
        'status' => RestitutionStatus::Completed,
    ])->save();

    return $restitution;
}

test('chiffres clés : comptages réels', function () {
    Declaration::factory()->count(2)->lost()->create();
    Declaration::factory()->lost()->create(['status' => DeclarationStatus::Found]);
    Declaration::factory()->found()->create();
    Declaration::factory()->mine()->create();
    completedRestitution(); // + 1 perte restituée, + 1 objet trouvé restitué

    $totals = AdminStats::totals();

    expect($totals['lost'])->toBe(4)
        ->and($totals['lost_searching'])->toBe(2)
        ->and($totals['found'])->toBe(2)
        ->and($totals['found_available'])->toBe(1)
        ->and($totals['mine'])->toBe(1)
        ->and($totals['restitutions'])->toBe(1)
        ->and($totals['resolution_rate'])->toBe(50.0);   // 2 pertes résolues sur 4
});

test('taux de résolution absent tant qu\'aucune perte n\'est déclarée', function () {
    expect(AdminStats::totals()['resolution_rate'])->toBeNull();

    $this->actingAs($this->admin)->get('/admin')->assertSee('data-stat="resolution">—<', false);
});

test('30 derniers jours : un point par jour, jours vides à zéro', function () {
    $this->travelTo(now()->subDays(3));
    Declaration::factory()->count(2)->lost()->create();
    $this->travelBack();
    $this->travelTo(now()->subDays(40));
    Declaration::factory()->lost()->create(); // hors période
    $this->travelBack();
    Declaration::factory()->found()->create();

    $points = AdminStats::daily()['declarations']['points'];

    expect($points)->toHaveCount(30)
        ->and(end($points)['value'])->toBe(1)
        ->and($points[26]['value'])->toBe(2)
        ->and(array_sum(array_column($points, 'value')))->toBe(3);
});

test('répartition par ville (plus active d\'abord) et par catégorie (toutes, dans l\'ordre)', function () {
    Declaration::factory()->count(3)->lost()->phone()->create(['city' => 'Koudougou']);
    Declaration::factory()->found()->idDocument(IdDocumentType::Cnib)->create(['city' => 'Kaya']);
    Declaration::factory()->mine()->create(); // jamais comptée : pas de lieu public

    expect(AdminStats::byCity())->toBe([['label' => 'Koudougou', 'value' => 3], ['label' => 'Kaya', 'value' => 1]])
        ->and(AdminStats::byCategory())->toBe([
            ['label' => 'Téléphone', 'value' => 3],
            ['label' => 'Ordinateur', 'value' => 0],
            ['label' => "Pièce d'identité", 'value' => 1],
        ]);
});

test("la vue d'ensemble affiche les graphiques, leurs données et les cartes à traiter", function () {
    Declaration::factory()->lost()->create(['city' => 'Koudougou']);

    $this->actingAs($this->admin)->get('/admin')->assertOk()
        ->assertSee('À traiter')
        ->assertSee('data-count="deletions"', false)
        ->assertSee('data-chart="nouvelles-declarations"', false)
        ->assertSee('data-chart="restitutions-terminees"', false)
        ->assertSee('data-chart="nouveaux-citoyens"', false)
        ->assertSee('data-chart="par-ville"', false)
        ->assertSee('Koudougou')
        ->assertSee('Voir les données');
});
