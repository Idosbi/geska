<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réserve un espace à un ou plusieurs rôles : `->middleware('role:citizen')`.
 * À placer après `auth`.
 *
 * Un autre rôle reçoit « introuvable » (404), jamais « accès refusé » : on ne
 * confirme pas qu'un espace existe à cette adresse (docs/regles-et-parcours.md, section 16).
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $request->user()?->role;

        if (! $role instanceof Role || ! in_array($role->value, $roles, true)) {
            abort(404);
        }

        return $next($request);
    }
}
