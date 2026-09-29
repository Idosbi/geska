<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // Inscription citoyen (docs/regles-et-parcours.md, section 11). Le rôle
        // n'est jamais fourni par le formulaire : citoyen par défaut.
        // Numéro normalisé avant la vérification d'unicité (+226XXXXXXXX).
        $request->merge(['phone' => Phone::normalize($request->input('phone'))]);

        $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'city' => ['required', Rule::in(config('geska.cities'))],
            'phone' => ['required', 'string', 'max:30', 'unique:'.User::class],
            'phone_is_whatsapp' => ['boolean'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'city' => $request->city,
            'phone' => $request->phone,
            'phone_is_whatsapp' => $request->boolean('phone_is_whatsapp'),
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route($user->homeRoute(), absolute: false));
    }
}
