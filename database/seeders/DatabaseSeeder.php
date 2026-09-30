<?php

namespace Database\Seeders;

use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\IdDocumentType;
use App\Enums\RestitutionStatus;
use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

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
        // Image d'exemple utilisée comme "preuve de possession" des fiches C'est à moi
        Storage::disk('public')->put('declarations/exemple-preuve.svg', <<<'SVG'
            <svg xmlns="http://www.w3.org/2000/svg" width="480" height="320" viewBox="0 0 480 320">
              <rect width="480" height="320" fill="#fff7ed"/>
              <rect x="150" y="50" width="180" height="220" rx="16" fill="#fed7aa"/>
              <text x="240" y="170" font-family="sans-serif" font-size="22" text-anchor="middle" fill="#9a3412">Preuve d'exemple</text>
            </svg>
            SVG);

        $admin = User::factory()->admin()->create(['email' => 'admin@geska.test']);

        $police = User::factory()->authority()->create([
            'email' => 'police.ouaga@geska.test',
            'city' => 'Ouagadougou',
            'authority_name' => 'Police Nationale — Ouagadougou',
            'authority_code' => 'police-ouagadougou',
            'phone' => '+22625306060', // téléphone du service (contact, pas de connexion)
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

        Declaration::factory()->mine()->phone()->for($citizen)->create(['brand' => 'Tecno', 'model' => 'Camon 40 Pro', 'title' => 'Tecno Camon 40 Pro']);
        Declaration::factory()->mine()->computer()->for($citizen)->create(['brand' => 'HP', 'model' => 'ProBook 450', 'title' => 'HP ProBook 450']);
        $lostPhone = Declaration::factory()->lost()->phone()->for($citizen)->create(['brand' => 'Apple', 'model' => 'iPhone 13', 'title' => 'Apple iPhone 13']);
        Declaration::factory()->lost()->idDocument(IdDocumentType::Cnib)->for($citizen)->create();
        $foundLaptop = Declaration::factory()->found()->computer()->for($citizen)->create(['brand' => 'Dell', 'model' => 'Latitude E7470', 'title' => 'Dell Latitude E7470']);

        // Message reçu via "Contacter" au sujet de l'ordinateur trouvé (page Messages)
        ContactMessage::factory()->for($foundLaptop)->create([
            'sender_name' => 'Moussa Traoré',
            'sender_email' => 'moussa.traore@example.com',
            'message' => "Bonjour, je pense que c'est mon ordinateur : il a un autocollant GesKa sur le capot. Comment puis-je le récupérer ?",
        ]);

        // Un autre citoyen a trouvé l'iPhone d'Awa (même IMEI) : correspondance
        // visible sur sa carte, pour essayer la restitution à double validation
        // (le trouveur se connecte avec trouveur@geska.test / password)
        $finder = User::factory()->create([
            'first_name' => 'Issa', 'last_name' => 'Sawadogo', 'city' => 'Ouagadougou',
            'phone' => '+22670000002', 'email' => 'trouveur@geska.test',
        ]);
        Declaration::factory()->found()->phone()->for($finder)->create([
            'brand' => 'Apple',
            'model' => null,
            'title' => 'Apple',
            'identifier' => $lostPhone->identifier,
            'city' => 'Ouagadougou',
            'location' => 'Marché de Rood Woko',
        ]);

        // Signalements officiels et autres citoyens, pour "Parcourir"
        Declaration::factory()->found()->idDocument(IdDocumentType::Passport)->for($police)->create(['is_official' => true]);
        // Pièces saisies par la police de Ouagadougou : de quoi remplir son tableau (pagination à 25)
        // Dates étalées sur 30 jours : les graphiques de l'admin ont une vraie évolution
        $lastMonth = fn () => ['created_at' => fake()->dateTimeBetween('-29 days')];
        Declaration::factory()->count(30)->found()->idDocument()->for($police)->state($lastMonth)->create([
            'is_official' => true, 'city' => 'Ouagadougou', 'location' => 'Commissariat central',
        ]);
        Declaration::factory()->count(8)->lost()->state($lastMonth)->create();
        Declaration::factory()->count(4)->found()->state($lastMonth)->create();
        User::factory()->count(12)->state($lastMonth)->create();

        // Premier événement de l'historique de chaque objet, comme à la publication
        Declaration::all()->each(fn (Declaration $d) => $d->recordEvent(DeclarationEventType::Declared, $d->user, $d->placeData()));

        Testimonial::factory()->count(3)->create();

        // Restitution bloquée depuis 20 jours (le trouveur n'a jamais confirmé) : à traiter par l'admin
        $staleLoss = Declaration::factory()->lost()->phone()->create(['status' => DeclarationStatus::InProgress, 'identifier' => '359876543210987']);
        $staleFound = Declaration::factory()->found()->phone()->create(['status' => DeclarationStatus::InProgress, 'identifier' => '359876543210987']);
        (new Restitution)->forceFill([
            'lost_declaration_id' => $staleLoss->id,
            'found_declaration_id' => $staleFound->id,
            'initiated_by' => $staleLoss->user_id,
            'status' => RestitutionStatus::Pending,
            'lost_confirmed_at' => now()->subDays(19),
            'created_at' => now()->subDays(20),
        ])->save();

        // Mini-admin (admin@geska.test) : une demande de suppression et un message à l'équipe
        User::factory()->create([
            'first_name' => 'Salif', 'last_name' => 'Kaboré', 'city' => 'Bobo-Dioulasso',
            'email' => 'salif.kabore@example.com', 'deletion_requested_at' => now()->subDays(2),
        ]);
        ContactMessage::factory()->create([
            'declaration_id' => null,
            'sender_name' => 'Mariam Zongo',
            'sender_email' => 'mariam.zongo@example.com',
            'subject' => 'Partenariat avec un marché',
            'message' => "Bonjour, je gère un point de collecte d'objets trouvés au marché de Rood Woko. Comment pouvons-nous travailler avec GesKa ?",
        ]);
    }
}
