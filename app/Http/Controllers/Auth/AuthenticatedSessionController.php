<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // Double authentification : le mot de passe est bon, mais personne n'est
        // connecté tant que le code de l'application n'est pas saisi
        $user = $request->user();
        if ($user->hasTwoFactor()) {
            Auth::guard('web')->logout();
            $request->session()->put(TwoFactorChallengeController::SESSION_KEY, [
                'id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => now()->timestamp,
            ]);

            return redirect()->route('two-factor.challenge');
        }

        $request->session()->regenerate();

        // Vers la page demandée avant la connexion, sinon l'espace du rôle
        return redirect()->intended(route($request->user()->homeRoute(), absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
