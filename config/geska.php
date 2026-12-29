<?php

/*
|--------------------------------------------------------------------------
| GesKa — réglages métier
|--------------------------------------------------------------------------
| Voir docs/regles-et-parcours.md. Les valeurs contrôlées (catégories,
| types, statuts...) sont des Enums dans app/Enums.
*/

// Villes, marques, délais, email de contact et FAQ sont modifiables depuis
// l'admin (Réglages) : les valeurs enregistrées en base remplacent celles-ci
// au démarrage (App\Support\Settings).
return [

    // Les 13 chefs-lieux de région du Burkina Faso : liste unique utilisée
    // pour les formulaires, les filtres et la validation.
    'cities' => [
        'Ouagadougou', 'Bobo-Dioulasso', 'Koudougou', 'Ouahigouya', 'Banfora',
        'Kaya', 'Tenkodogo', "Fada N'Gourma", 'Dédougou', 'Gaoua', 'Dori', 'Manga', 'Ziniaré',
    ],

    // Photos (déclarations, avatars) : taille maximale en kilo-octets
    'photo_max_kb' => 2048,

    // Restitution sans confirmation depuis ce nombre de jours : « bloquée » (mini-admin)
    'restitution_stale_days' => 14,

    // Restitution en cours : jours (depuis son lancement) où le propriétaire reçoit un
    // rappel de confirmer qu'il a récupéré son objet. Au-delà, c'est l'admin qui intervient.
    'restitution_reminder_days' => [3, 7],

    // Cession d'un objet C'est à moi : jours laissés au nouveau détenteur pour accepter
    'transfer_days' => 7,

    // Déclaration supprimée par l'équipe : restaurable depuis la corbeille pendant
    // ce nombre de jours, puis effacée pour de bon
    'trash_days' => 30,

    // Marques proposées dans le formulaire de déclaration (saisie libre possible)
    'brands' => [
        'phone' => ['Tecno', 'Infinix', 'Itel', 'Samsung', 'Apple', 'Xiaomi', 'Huawei', 'Oppo', 'Realme', 'Nokia'],
        'computer' => ['HP', 'Dell', 'Lenovo', 'Apple', 'Asus', 'Acer', 'Toshiba', 'Microsoft', 'MSI'],
    ],

    // Géolocalisation approximative d'une adresse IP : ville d'où un numéro a été
    // vérifié, indiquée au déclarant (App\Support\IpLocation). {ip} est remplacé par
    // l'adresse ; la réponse JSON doit contenir un champ "city". Vide = désactivé.
    'geoip' => [
        'url' => env('GESKA_GEOIP_URL', 'https://ipwho.is/{ip}'),
    ],

    // Coordonnées publiques de l'équipe (pied de page, page Contact)
    'contact' => [
        'email' => env('GESKA_CONTACT_EMAIL', 'contact@geska.bf'),
    ],

];
