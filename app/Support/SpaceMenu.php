<?php

namespace App\Support;

use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\Role;
use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Models\Testimonial;
use App\Models\User;

/**
 * Sidebar de chaque espace, par rôle : une seule source de vérité
 * (docs/regles-et-parcours.md, sections 12, 14 et 15). Citoyen, autorité et
 * admin partagent le même layout, chacun avec sa liste.
 *
 * Le menu est une liste de blocs : ['title' => ?string, 'items' => [...]].
 * Chaque entrée : key (comparée à la page active), label, icon (Lucide),
 * route, count (compteur optionnel, voir counts()).
 */
final class SpaceMenu
{
    /**
     * @return list<array{title: ?string, items: list<array{key: string, label: string, icon: string, route: string, count?: string}>}>
     */
    public static function for(User $user): array
    {
        return match ($user->role) {
            Role::Citizen => [
                ['title' => null, 'items' => [
                    ['key' => 'overview', 'label' => "Vue d'ensemble", 'icon' => 'layout-dashboard', 'route' => 'citizen.home'],
                ]],
                ['title' => 'Mes objets', 'items' => [
                    ['key' => 'lost', 'label' => 'Objets perdus', 'icon' => 'search', 'route' => 'citizen.lost', 'count' => 'lost'],
                    ['key' => 'mine', 'label' => "C'est à moi", 'icon' => 'badge-check', 'route' => 'citizen.mine', 'count' => 'mine'],
                ]],
                ['title' => 'Objets trouvés', 'items' => [
                    ['key' => 'found', 'label' => 'Objets trouvés', 'icon' => 'package-check', 'route' => 'citizen.found', 'count' => 'found'],
                    ['key' => 'returned', 'label' => 'Objets restitués', 'icon' => 'handshake', 'route' => 'citizen.returned', 'count' => 'returned'],
                ]],
                ['title' => null, 'items' => [
                    ['key' => 'inbox', 'label' => 'Boîte de réception', 'icon' => 'inbox', 'route' => 'citizen.inbox', 'count' => 'inbox'],
                    ['key' => 'help', 'label' => 'Aide et support', 'icon' => 'life-buoy', 'route' => 'citizen.help'],
                    ['key' => 'settings', 'label' => 'Paramètres', 'icon' => 'settings', 'route' => 'citizen.settings'],
                    ['key' => 'testimonial', 'label' => 'Mon avis', 'icon' => 'star', 'route' => 'citizen.testimonial'],
                ]],
            ],
            Role::Authority => [
                ['title' => null, 'items' => [
                    ['key' => 'overview', 'label' => "Vue d'ensemble", 'icon' => 'layout-dashboard', 'route' => 'authority.home'],
                    ['key' => 'browse', 'label' => 'Tous mes signalements', 'icon' => 'layout-grid', 'route' => 'authority.browse'],
                ]],
                ['title' => 'Signalements', 'items' => [
                    ['key' => 'lost', 'label' => 'Perdus / volés', 'icon' => 'search', 'route' => 'authority.lost', 'count' => 'lost'],
                    ['key' => 'found', 'label' => 'Saisis / trouvés', 'icon' => 'package-check', 'route' => 'authority.found', 'count' => 'found'],
                    ['key' => 'returned', 'label' => 'Objets restitués', 'icon' => 'handshake', 'route' => 'authority.returned', 'count' => 'returned'],
                ]],
                ['title' => null, 'items' => [
                    ['key' => 'inbox', 'label' => 'Boîte de réception', 'icon' => 'inbox', 'route' => 'authority.inbox', 'count' => 'inbox'],
                    ['key' => 'help', 'label' => 'Aide et support', 'icon' => 'life-buoy', 'route' => 'authority.help'],
                    ['key' => 'settings', 'label' => 'Paramètres', 'icon' => 'settings', 'route' => 'authority.settings'],
                ]],
            ],
            Role::Admin => [
                ['title' => null, 'items' => [
                    ['key' => 'overview', 'label' => "Vue d'ensemble", 'icon' => 'layout-dashboard', 'route' => 'admin.home'],
                ]],
                ['title' => 'Objets', 'items' => [
                    ['key' => 'declarations', 'label' => 'Déclarations', 'icon' => 'files', 'route' => 'admin.declarations'],
                    ['key' => 'restitutions', 'label' => 'Restitutions bloquées', 'icon' => 'handshake', 'route' => 'admin.restitutions', 'count' => 'restitutions'],
                    ['key' => 'duplicates', 'label' => 'Numéros en double', 'icon' => 'copy', 'route' => 'admin.duplicates', 'count' => 'duplicates'],
                    ['key' => 'trash', 'label' => 'Corbeille', 'icon' => 'trash-2', 'route' => 'admin.trash', 'count' => 'trash'],
                ]],
                ['title' => 'Modération', 'items' => [
                    ['key' => 'deletions', 'label' => 'Suppressions de compte', 'icon' => 'user-x', 'route' => 'admin.deletions', 'count' => 'deletions'],
                    ['key' => 'reports', 'label' => 'Messages signalés', 'icon' => 'flag', 'route' => 'admin.reports', 'count' => 'reports'],
                    ['key' => 'testimonials', 'label' => 'Avis', 'icon' => 'star', 'route' => 'admin.testimonials', 'count' => 'testimonials'],
                    ['key' => 'messages', 'label' => "Messages à l'équipe", 'icon' => 'inbox', 'route' => 'admin.messages', 'count' => 'messages'],
                ]],
                ['title' => 'Comptes', 'items' => [
                    ['key' => 'users', 'label' => 'Utilisateurs', 'icon' => 'users', 'route' => 'admin.users'],
                    ['key' => 'authorities', 'label' => 'Comptes autorité', 'icon' => 'shield-check', 'route' => 'admin.authorities', 'count' => 'authorities'],
                    ['key' => 'administrators', 'label' => 'Administrateurs', 'icon' => 'lock-keyhole', 'route' => 'admin.administrators'],
                ]],
                ['title' => 'Administration', 'items' => [
                    ['key' => 'log', 'label' => 'Journal des actions', 'icon' => 'scroll-text', 'route' => 'admin.log'],
                    ['key' => 'settings', 'label' => 'Réglages', 'icon' => 'sliders-horizontal', 'route' => 'admin.settings'],
                    ['key' => 'account', 'label' => 'Mon compte', 'icon' => 'user-cog', 'route' => 'admin.account'],
                ]],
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
     * Compteurs de la sidebar : les pertes en cours, les objets trouvés en
     * attente de leur propriétaire, les objets restitués, les éléments non lus
     * de la boîte de réception (notifications + messages).
     *
     * @return array{lost: int, mine: int, found: int, returned: int, inbox: int}
     */
    public static function counts(User $user): array
    {
        if ($user->isAdmin()) {
            return self::adminCounts();
        }

        $found = fn () => $user->declarations()->ofType(DeclarationType::Found);

        return [
            'lost' => $user->declarations()->activeLoss()->count(),
            // Objets en main seulement : une fiche déclarée perdue est comptée dans les pertes
            'mine' => $user->declarations()->ofType(DeclarationType::Mine)->where('status', DeclarationStatus::Owned)->count(),
            'found' => $found()->whereIn('status', [DeclarationStatus::Found, DeclarationStatus::InProgress])->count(),
            'returned' => $found()->where('status', DeclarationStatus::Returned)->count(),
            'inbox' => Inbox::unreadCount($user),
        ];
    }

    /**
     * Compteurs du mini-admin : demandes de suppression en attente, avis
     * publiés, messages à l'équipe non lus, comptes autorité.
     *
     * Plus : numéros enregistrés par plusieurs comptes, corbeille, messages signalés.
     *
     * @return array{restitutions: int, deletions: int, testimonials: int, messages: int, authorities: int, duplicates: int, trash: int, reports: int}
     */
    public static function adminCounts(): array
    {
        return [
            'duplicates' => DuplicateIdentifiers::count(),
            'trash' => Declaration::onlyTrashed()->count(),
            'reports' => ContactMessage::pendingReport()->count(),
            'restitutions' => Restitution::stale()->count(),
            'deletions' => User::whereNotNull('deletion_requested_at')->count(),
            'testimonials' => Testimonial::published()->count(),
            'messages' => ContactMessage::forTeam()->unread()->count(),
            'authorities' => User::where('role', Role::Authority)->count(),
        ];
    }
}
