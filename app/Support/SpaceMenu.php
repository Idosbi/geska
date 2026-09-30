<?php

namespace App\Support;

use App\Enums\DeclarationType;
use App\Enums\Role;
use App\Models\ContactMessage;
use App\Models\User;

/**
 * Entrées de la sidebar de chaque espace, par rôle : une seule source de
 * vérité (docs/regles-et-parcours.md, section 12). L'espace autorité
 * réutilisera le même layout avec sa propre liste.
 *
 * Chaque entrée : key (comparée à la page active), label, icon (Lucide),
 * route, count (compteur optionnel, voir counts()).
 */
final class SpaceMenu
{
    /**
     * @return list<array{key: string, label: string, icon: string, route: string, count?: string}>
     */
    public static function for(User $user): array
    {
        return match ($user->role) {
            Role::Citizen => [
                ['key' => 'overview',     'label' => "Vue d'ensemble", 'icon' => 'layout-dashboard', 'route' => 'citizen.home'],
                ['key' => 'lost',         'label' => 'Objets perdus',  'icon' => 'search',           'route' => 'citizen.lost',     'count' => 'lost'],
                ['key' => 'found',        'label' => 'Objets trouvés', 'icon' => 'package-check',    'route' => 'citizen.found',    'count' => 'found'],
                ['key' => 'mine',         'label' => "C'est à moi",    'icon' => 'badge-check',      'route' => 'citizen.mine',     'count' => 'mine'],
                ['key' => 'history',      'label' => 'Historique',     'icon' => 'history',          'route' => 'citizen.history'],
                ['key' => 'messages',     'label' => 'Messages',       'icon' => 'inbox',            'route' => 'citizen.messages', 'count' => 'messages'],
                ['key' => 'settings',     'label' => 'Paramètres',     'icon' => 'settings',         'route' => 'citizen.settings'],
                ['key' => 'testimonial',  'label' => 'Mon avis',       'icon' => 'star',             'route' => 'citizen.testimonial'],
            ],
            default => [],
        };
    }

    /** Route du profil (lien "Voir mon profil" en bas de la sidebar) */
    public static function profileRoute(User $user): ?string
    {
        return $user->isCitizen() ? 'citizen.profile' : null;
    }

    /**
     * Compteurs de la sidebar. "Objets perdus" ne compte que les pertes en
     * cours : un objet retrouvé ou restitué quitte la liste (section 5).
     *
     * Messages : seulement les non lus.
     *
     * @return array{lost: int, found: int, mine: int, messages: int}
     */
    public static function counts(User $user): array
    {
        return [
            'lost' => $user->declarations()->activeLoss()->count(),
            'found' => $user->declarations()->ofType(DeclarationType::Found)->count(),
            'mine' => $user->declarations()->ofType(DeclarationType::Mine)->count(),
            'messages' => ContactMessage::receivedBy($user)->unread()->count(),
        ];
    }
}
