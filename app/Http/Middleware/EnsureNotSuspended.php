<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un compte suspendu par l'admin est déconnecté à sa prochaine requête, même
 * s'il avait une session ouverte (docs/regles-et-parcours.md, section 14).
 */
class EnsureNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isSuspended()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => __('Ce compte est suspendu. Contactez l\'équipe GesKa pour en savoir plus.')]);
        }

        return $next($request);
    }
}
