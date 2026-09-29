<?php

namespace Database\Seeders;

use App\Enums\IdDocumentType;
use App\Models\Declaration;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Données de DÉVELOPPEMENT uniquement (php artisan migrate:fresh --seed).
 * Tous les comptes ont le mot de passe "password".
 *
 * Pas de WithoutModelEvents : la normalisation des numéros (événement
 * `saving` de Declaration) doit s'appliquer comme dans l'application.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@geska.test']);

        $police = User::factory()->authority()->create([
            'email' => 'police.ouaga@geska.test',
            'city' => 'Ouagadougou',
            'authority_name' => 'Police Nationale — Ouagadougou',
            'authority_code' => 'police-ouagadougou',
        ]);
        User::factory()->authority()->create([
            'email' => 'gendarmerie.bobo@geska.test',
            'city' => 'Bobo-Dioulasso',
            'authority_name' => 'Gendarmerie Nationale — Bobo-Dioulasso',
            'authority_code' => 'gendarmerie-bobo-dioulasso',
        ]);

        // Citoyen de démonstration : connexion par email ou par numéro
        $citizen = User::factory()->create([
            'first_name' => 'Awa',
            'last_name' => 'Ouédraogo',
            'city' => 'Ouagadougou',
            'phone' => '+22670000001',
            'phone_is_whatsapp' => true,
            'email' => 'citoyen@geska.test',
        ]);

        Declaration::factory()->mine()->phone()->for($citizen)->create(['title' => 'Tecno Camon 40 Pro']);
        Declaration::factory()->mine()->computer()->for($citizen)->create(['title' => 'HP ProBook 450']);
        Declaration::factory()->lost()->phone()->for($citizen)->create(['title' => 'iPhone 13 noir']);
        Declaration::factory()->lost()->idDocument(IdDocumentType::Cnib)->for($citizen)->create();
        Declaration::factory()->found()->computer()->for($citizen)->create(['title' => 'Dell Latitude']);

        // Signalements officiels et autres citoyens, pour "Parcourir"
        Declaration::factory()->found()->idDocument(IdDocumentType::Passport)->for($police)->create(['is_official' => true]);
        Declaration::factory()->count(8)->lost()->create();
        Declaration::factory()->count(4)->found()->create();

        Testimonial::factory()->count(3)->create();
    }
}
