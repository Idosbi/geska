<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Connexion, étape 2, pour un compte à double authentification : le mot de
 * passe était bon (AuthenticatedSessionController), reste le code à 6 chiffres
 * de l'application. Tant qu'il n'est pas saisi, personne n'est connecté.
 */
class TwoFactorChallengeController extends Controller
{
    /** Clé de session : ['id' => compte en attente, 'remember' => bool, 'at' => timestamp] */
    public const SESSION_KEY = 'two_factor_pending';

    /** Délai pour saisir le code après le mot de passe */
    private const TTL_MINUTES = 10;

    /** 5 essais par minute : un code à 6 chiffres ne doit pas pouvoir être deviné */
    private const MAX_ATTEMPTS = 5;

    public function create(Request $request): View|RedirectResponse
    {
        return $this->pending($request) ? view('auth.two-factor-challenge') : redirect()->route('login');
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $pending = $this->pending($request);
        $user = $pending ? User::find($pending['id']) : null;
        if (! $user?->hasTwoFactor() || $user->isSuspended()) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('login')->withErrors(['login' => 'Votre session a expiré. Reconnectez-vous.']);
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);

        $throttleKey = 'two-factor:'.$user->id;
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages(['code' => 'Trop d\'essais. Réessayez dans '.RateLimiter::availableIn($throttleKey).' secondes.']);
        }

        if (! Totp::verify($user->two_factor_secret, $data['code'])) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages(['code' => 'Code incorrect.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->forget(self::SESSION_KEY);
        Auth::login($user, $pending['remember']);
        $request->session()->regenerate();

        return redirect()->intended(route($user->homeRoute(), absolute: false));
    }

    /**
     * @return array{id: int, remember: bool, at: int}|null
     */
    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        return $pending && $pending['at'] >= now()->subMinutes(self::TTL_MINUTES)->timestamp ? $pending : null;
    }
}
