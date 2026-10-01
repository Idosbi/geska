<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Comptes administrateur (docs/regles-et-parcours.md, section 14) : créés
 * uniquement par un administrateur, jamais par inscription. On ne supprime pas
 * son propre compte : il reste donc toujours au moins un administrateur.
 */
class AdministratorController extends Controller
{
    public function index(): View
    {
        return view('admin.administrators', [
            'administrators' => User::where('role', Role::Admin)->oldest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('administrator', [
            'email' => ['required', 'string', 'lowercase', 'email', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(12)],
            // Créer un compte qui peut tout faire : le mot de passe de l'admin connecté est exigé
            'current_password' => ['required', 'current_password'],
        ]);

        $administrator = new User(['email' => $data['email'], 'password' => $data['password']]);
        // Rôle : jamais assignable en masse
        $administrator->forceFill(['role' => Role::Admin, 'email_verified_at' => now()])->save();
        AdminAction::record('admin.created', $administrator->email);

        return back()->with('status', "Administrateur {$administrator->email} créé. Transmettez-lui son mot de passe : il le changera dans « Mon compte ».");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 404);

        if ($user->is($request->user())) {
            return back()->withErrors(['status' => 'Vous ne pouvez pas supprimer votre propre compte : demandez-le à un autre administrateur.']);
        }

        $email = $user->email;
        $user->delete();
        AdminAction::record('admin.deleted', $email);

        return back()->with('status', "Administrateur {$email} supprimé.");
    }

    /** Téléphone perdu : un autre administrateur retire la double authentification */
    public function resetTwoFactor(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isAdmin() && ! $user->is($request->user()), 404);

        $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        AdminAction::record('admin.two_factor_reset', $user->email);

        return back()->with('status', "Double authentification retirée pour {$user->email} : il se connecte avec son seul mot de passe et peut la réactiver.");
    }
}
