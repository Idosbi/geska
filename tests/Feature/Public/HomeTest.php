<?php

use App\Enums\DeclarationStatus;
use App\Enums\RestitutionStatus;
use App\Enums\TestimonialStatus;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Models\Testimonial;
use App\Models\User;

/*
| Accueil et layout du site public : docs/regles-et-parcours.md, section 13.
*/

test("l'accueil s'affiche pour un visiteur, avec la vérification rapide", function () {
    $this->get('/')->assertOk()
        ->assertSee('Retrouvez ce qui vous appartient')
        ->assertSee('action="'.route('verify').'"', false)
        ->assertSee('Comment trouver son IMEI ?')
        ->assertSee('Créer mon compte gratuitement');
});

test('navbar : visiteur → Se connecter et Déclarer ; citoyen → Mon espace', function () {
    $this->get('/')->assertSee('Se connecter')->assertSee(route('citizen.declare'), false)->assertDontSee('Mon espace');

    $this->actingAs(User::factory()->create())->get('/')
        ->assertSee('Mon espace')->assertDontSee('Se connecter')->assertSee('Aller à mon espace');
});

test("un visiteur qui clique « Déclarer » est invité à se connecter", function () {
    $this->get(route('citizen.declare'))->assertRedirect(route('login'));
});

test("« Déclarer » mène au formulaire de l'autorité ; jamais pour l'admin", function () {
    $this->actingAs(User::factory()->authority()->create())->get('/')
        ->assertSee(route('authority.declare'), false)
        ->assertDontSee(route('citizen.declare'), false);

    $this->actingAs(User::factory()->admin()->create())->get('/')
        ->assertSee('Mon espace')
        ->assertDontSee(route('citizen.declare'), false)
        ->assertDontSee(route('authority.declare'), false);
});

test('statistiques : objets déclarés, restitués, citoyens, villes', function () {
    Declaration::factory()->count(2)->lost()->create();
    Declaration::factory()->found()->create();
    Declaration::factory()->mine()->create(); // une fiche C'est à moi n'est pas une déclaration publique
    $restitution = new Restitution;
    $restitution->forceFill([
        'lost_declaration_id' => Declaration::factory()->lost()->create(['status' => DeclarationStatus::Returned])->id,
        'found_declaration_id' => Declaration::factory()->found()->create(['status' => DeclarationStatus::Returned])->id,
        'initiated_by' => User::factory()->create()->id,
        'status' => RestitutionStatus::Completed,
    ])->save();

    preg_match_all('/data-stat>([^<]+)</', $this->get('/')->getContent(), $values);

    expect($values[1])->toBe(['5', '1', (string) User::count(), '13']);
});

test('les 3 derniers avis publiés, jamais les avis masqués ni le nom complet', function () {
    $author = User::factory()->create(['first_name' => 'Awa', 'last_name' => 'Ouédraogo', 'city' => 'Koudougou']);
    Testimonial::factory()->count(3)->create(['created_at' => now()->subDay()]);
    Testimonial::factory()->for($author)->create(['message' => 'Le plus récent']);
    Testimonial::factory()->create(['message' => 'Avis masqué', 'status' => TestimonialStatus::Hidden]);

    $response = $this->get('/');

    expect(substr_count($response->getContent(), 'data-testimonial'))->toBe(3);
    $response->assertSee('Le plus récent')
        ->assertSee('Awa O.')
        ->assertSee('Koudougou')
        ->assertDontSee('Ouédraogo')
        ->assertDontSee('Avis masqué');
});

test("sans avis publié, la section Témoignages n'apparaît pas", function () {
    $this->get('/')->assertDontSee('Témoignages');
});
