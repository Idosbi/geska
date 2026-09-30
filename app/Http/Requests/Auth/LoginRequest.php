<?php

namespace App\Http\Requests\Auth;

use App\Enums\Role;
use App\Support\Phone;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Connexion unique pour tous les rôles : l'identifiant est un email, ou le
 * numéro de téléphone d'un citoyen (docs/regles-et-parcours.md, sections 2 et 11).
 */
class LoginRequest extends FormRequest
{
    /** Anti-brute-force : 5 échecs par identifiant et par IP, puis blocage de 30 s */
    public const MAX_ATTEMPTS = 5;

    public const LOCK_SECONDS = 30;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt([...$this->credentialField(), 'password' => $this->string('password')->value()], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), self::LOCK_SECONDS);

            // Même message que le compte existe ou non : ne rien révéler
            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        // Compte suspendu par l'admin (section 14) : bon mot de passe, mais pas d'accès
        if (Auth::user()->isSuspended()) {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages([
                'login' => "Ce compte est suspendu. Contactez l'équipe GesKa pour en savoir plus.",
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Colonne recherchée : email s'il contient "@", sinon téléphone normalisé.
     * Le téléphone ne connecte qu'un citoyen : celui d'une autorité est un numéro
     * de contact du service, pas un identifiant (elle se connecte par email).
     *
     * @return array{email: string}|array{phone: string, role: string}
     */
    private function credentialField(): array
    {
        $login = trim($this->string('login')->value());

        return str_contains($login, '@')
            ? ['email' => Str::lower($login)]
            : ['phone' => (string) Phone::normalize($login), 'role' => Role::Citizen->value];
    }

    public function throttleKey(): string
    {
        return Str::transliterate(implode('', $this->credentialField()).'|'.$this->ip());
    }
}
