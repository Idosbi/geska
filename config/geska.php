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

];
