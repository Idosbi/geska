<?php

/*
|--------------------------------------------------------------------------
| GesKa — réglages métier
|--------------------------------------------------------------------------
| Voir docs/regles-et-parcours.md. Les valeurs contrôlées (catégories,
| types, statuts...) sont des Enums dans app/Enums.
*/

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

    // Marques proposées dans le formulaire de déclaration (saisie libre possible)
    'brands' => [
        'phone' => ['Tecno', 'Infinix', 'Itel', 'Samsung', 'Apple', 'Xiaomi', 'Huawei', 'Oppo', 'Realme', 'Nokia'],
        'computer' => ['HP', 'Dell', 'Lenovo', 'Apple', 'Asus', 'Acer', 'Toshiba', 'Microsoft', 'MSI'],
    ],

    // Coordonnées publiques de l'équipe (pied de page, page Contact)
    'contact' => [
        'email' => env('GESKA_CONTACT_EMAIL', 'contact@geska.bf'),
    ],

];
