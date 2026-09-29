<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Mot de passe oublié, étape 2 : saisie du code reçu par email et du
 * nouveau mot de passe. 5 essais par code, pour qu'un code à 6 chiffres
 * ne puisse pas être deviné par essais successifs.
 */
class NewPasswordController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public static function attemptsKey(string $email): string
    {
        return 'reset-code:'.Str::lower($email);
    }

    public function create(Request $request): View
    {
        return view('auth.reset-password', ['email' => $request->query('email', '')]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $email = Str::lower($request->string('email')->value());
        $attemptsKey = self::attemptsKey($email);

        if (RateLimiter::tooManyAttempts($attemptsKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'code' => 'Trop d\'essais. Demandez un nouveau code.',
            ]);
        }

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();
        $expired = ! $record
            || Carbon::parse($record->created_at)->addMinutes(PasswordResetLinkController::CODE_TTL_MINUTES)->isPast();
        $user = User::where('email', $email)->first();

        if ($expired || ! $user || ! Hash::check($request->string('code')->value(), $record->token)) {
            RateLimiter::hit($attemptsKey, PasswordResetLinkController::CODE_TTL_MINUTES * 60);

            throw ValidationException::withMessages([
                'code' => 'Code invalide ou expiré.',
            ]);
        }

        $user->forceFill([
            'password' => $request->string('password')->value(),
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        RateLimiter::clear($attemptsKey);

        event(new PasswordReset($user));

        return redirect()->route('login')->with('status', 'Votre mot de passe a été réinitialisé. Vous pouvez vous connecter.');
    }
}
