<?php

namespace App\Support;

use App\Enums\DeclarationType;
use App\Models\User;

/**
 * Espace connecté d'un utilisateur : citoyen (/citoyen, routes citizen.*) ou
 * autorité (/autorite, routes authority.*). Les deux partagent contrôleurs,
 * vues et composants (docs/regles-et-parcours.md, section 15) ; ce qui diffère
 * (préfixe des routes, libellés) passe par ici.
 */
final class Space
{
    /** Préfixe des routes de l'espace : "citizen" ou "authority" */
    public static function prefix(?User $user = null): string
    {
        $user ??= auth()->user();

        return $user?->isAuthority() ? 'authority' : 'citizen';
    }

    /**
     * URL d'une route de l'espace de l'utilisateur (connecté par défaut, ou
     * $for : destinataire d'une notification).
     *
     * @param mixed $parameters
     */
    public static function route(string $name, $parameters = [], bool $absolute = true, ?User $for = null): string
    {
        return route(self::prefix($for).'.'.$name, $parameters, $absolute);
    }

    /** Nom complet d'une route de l'espace (ex. "authority.lost") */
    public static function routeName(string $name, ?User $user = null): string
    {
        return self::prefix($user).'.'.$name;
    }

    /**
     * Libellé d'un type de déclaration : « Objet perdu / volé » et « Objet saisi /
     * trouvé » pour une autorité.
     */
    public static function typeLabel(DeclarationType $type, ?User $user = null): string
    {
        $user ??= auth()->user();
        if (! $user?->isAuthority()) {
            return $type->label();
        }

        return match ($type) {
            DeclarationType::Lost => 'Objet perdu / volé',
            DeclarationType::Found => 'Objet saisi / trouvé',
            DeclarationType::Mine => $type->label(),
        };
    }
}
