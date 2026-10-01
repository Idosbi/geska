<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Double authentification de l'administrateur (Mon compte) : en plus du mot de
 * passe, le code à 6 chiffres d'une application d'authentification. Activée en
 * deux temps : la clé est créée, puis confirmée par un premier code (pour ne pas
 * se bloquer dehors avec une application mal configurée).
 */
class TwoFactorController extends Controller
{
    /** Étape 1 : crée la clé à saisir dans l'application */
    public function enable(Request $request): RedirectResponse
    {
        $request->validateWithBag('twoFactor', ['current_password' => ['required', 'current_password']]);

        $user = $request->user();
        if (! $user->hasTwoFactor()) {
            $user->forceFill(['two_factor_secret' => Totp::generateSecret(), 'two_factor_confirmed_at' => null])->save();
        }

        return back();
    }

    /** Étape 2 : un premier code prouve que l'application est bien configurée */
    public function confirm(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('twoFactor', ['code' => ['required', 'string', 'max:10']]);

        $user = $request->user();
        abort_unless($user->two_factor_secret && ! $user->hasTwoFactor(), 404);

        if (! Totp::verify($user->two_factor_secret, $data['code'])) {
            throw ValidationException::withMessages(['code' => "Code incorrect. Vérifiez la clé saisie dans l'application et l'heure de votre téléphone."])->errorBag('twoFactor');
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return back()->with('status', 'Double authentification activée : un code vous sera demandé à chaque connexion.');
    }

    /** Désactivation, ou abandon d'une activation en cours */
    public function disable(Request $request): RedirectResponse
    {
        $request->validateWithBag('twoFactor', ['current_password' => ['required', 'current_password']]);

        $request->user()->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();

        return back()->with('status', 'Double authentification désactivée.');
    }
}
