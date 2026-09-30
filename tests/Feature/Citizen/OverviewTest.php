<?php

use App\Enums\DeclarationStatus;
use App\Models\Declaration;
use App\Models\User;
use Illuminate\Support\Str;

/*
| Layout de l'espace et Vue d'ensemble : docs/regles-et-parcours.md, section 12.
*/

/** Clé de l'entrée de menu marquée active (aria-current), quelle que soit la mise en forme du HTML */
function activeMenu(string $html): ?string
{
    return preg_match('/data-menu="([a-z]+)"\s+aria-current="page"/', $html, $m) ? $m[1] : null;
}

beforeEach(function () {
    $this->citizen = User::factory()->create([
        'first_name' => 'Awa',
        'last_name' => 'Ouédraogo',
        'email' => 'awa@example.com',
        'created_at' => '2026-03-15 10:00:00',
    ]);
});

test('la sidebar affiche les entrées du menu en blocs, Vue d\'ensemble active', function () {
    $response = $this->actingAs($this->citizen)->get('/citoyen')->assertOk();
    $html = $response->getContent();
    $menu = substr($html, strpos($html, '<nav'), strpos($html, '</nav>') - strpos($html, '<nav'));

    preg_match_all('/data-menu="([a-z]+)"/', $menu, $keys);
    expect($keys[1])->toBe(['overview', 'lost', 'mine', 'found', 'returned', 'inbox', 'help', 'settings', 'testimonial'])
        ->and($menu)->toContain('Mes objets')
        ->and($menu)->toContain('Objets trouvés')
        ->and($menu)->not->toContain('Historique');
    expect(activeMenu($html))->toBe('overview');
    $response->assertSee('Voir mon profil')
        ->assertSee('Déconnexion')
        ->assertDontSee('Retour au site');
});

test('toutes les entrées du menu mènent à une page', function (string $url, string $active) {
    $response = $this->actingAs($this->citizen)->get($url)->assertOk();

    expect(activeMenu($response->getContent()))->toBe($active);
})->with([
    ['/citoyen/objets-perdus', 'lost'],
    ['/citoyen/objets-trouves', 'found'],
    ['/citoyen/c-est-a-moi', 'mine'],
    ['/citoyen/objets-restitues', 'returned'],
    ['/citoyen/boite-de-reception', 'inbox'],
    ['/citoyen/aide', 'help'],
    ['/citoyen/parametres', 'settings'],
    ['/citoyen/mon-avis', 'testimonial'],
]);

test('carte profil : nom et date d\'inscription en français, jamais l\'email', function () {
    $this->actingAs($this->citizen)->get('/citoyen')
        ->assertSee('Awa Ouédraogo')
        ->assertSee('Membre depuis mars 2026')
        ->assertDontSee('awa@example.com');
});

test('compteurs : seules les pertes en cours comptent dans Objets perdus', function () {
    Declaration::factory()->count(2)->lost()->for($this->citizen)->create();
    $retrouvee = Declaration::factory()->lost()->for($this->citizen)->create();
    $retrouvee->forceFill(['status' => DeclarationStatus::Found])->save();
    Declaration::factory()->found()->for($this->citizen)->create();
    Declaration::factory()->count(3)->mine()->for($this->citizen)->create();
    Declaration::factory()->lost()->create(); // d'un autre citoyen

    $this->actingAs($this->citizen)->get('/citoyen')
        ->assertSee('data-count="lost">2<', false)
        ->assertSee('data-count="found">1<', false)
        ->assertSee('data-count="mine">3<', false);
});

test('vérification rapide depuis la Vue d\'ensemble', function () {
    Declaration::factory()->lost()->phone()->create(['identifier' => '356938035643809']);

    $this->actingAs($this->citizen)->get('/citoyen?category=phone&identifier=356938035643809')
        ->assertOk()
        ->assertSee('data-verification="flagged"', false)
        ->assertSee('Objet non recommandé');
});

test('vérification rapide : format invalide refusé avec un message clair', function () {
    $this->actingAs($this->citizen)->get('/citoyen?category=phone&identifier=ABC')
        ->assertOk()
        ->assertSee("L&#039;IMEI ne doit contenir que des chiffres", false)
        ->assertDontSee('data-verification', false);
});

test('les 5 dernières notifications sont affichées', function () {
    foreach (range(1, 6) as $i) {
        $this->citizen->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test',
            'data' => ['title' => "Notification numéro $i", 'message' => 'Détail', 'link' => '/citoyen'],
            'created_at' => now()->addMinutes($i),
        ]);
    }

    $this->actingAs($this->citizen)->get('/citoyen')
        ->assertSee('Notification numéro 6')
        ->assertSee('Notification numéro 2')
        // la cloche affiche jusqu'à 10 notifications : la 1re y apparaît une seule fois
        ->assertSeeInOrder(['Notification numéro 1']);
});
