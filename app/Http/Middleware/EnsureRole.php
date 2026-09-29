<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réserve un espace à un ou plusieurs rôles : `->middleware('role:citizen')`.
 * À placer après `auth`.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $request->user()?->role;

        if (! $role instanceof Role || ! in_array($role->value, $roles, true)) {
            abort(403);
        }

        return $next($request);
    }
}
