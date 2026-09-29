<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PasswordResetCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Mot de passe oublié, étape 1 : envoi d'un code à 6 chiffres par email
 * (docs/regles-et-parcours.md, section 11). Le code est stocké haché dans
 * `password_reset_tokens` ; l'étape 2 est NewPasswordController.
 */
class PasswordResetLinkController extends Controller
{
    public const CODE_TTL_MINUTES = 15;

    /** Limite d'envoi de codes par adresse (évite d'inonder une boîte mail) */
    private const MAX_REQUESTS = 3;

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = Str::lower($request->string('email')->value());
        $user = User::where('email', $email)->first();
        $throttleKey = 'reset-request:'.$email;

        if ($user && ! RateLimiter::tooManyAttempts($throttleKey, self::MAX_REQUESTS)) {
            RateLimiter::hit($throttleKey, self::CODE_TTL_MINUTES * 60);

            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                ['token' => Hash::make($code), 'created_at' => now()],
            );
            // Nouveau code : les essais de saisie repartent de zéro
            RateLimiter::clear(NewPasswordController::attemptsKey($email));

            $user->notify(new PasswordResetCode($code));
        }

        // Même réponse que le compte existe ou non : ne rien révéler
        return redirect()->route('password.reset', ['email' => $email])->with('status',
            'Si un compte existe pour cette adresse, un code à 6 chiffres vient d\'y être envoyé. Il est valable '.self::CODE_TTL_MINUTES.' minutes.');
    }
}
