<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeclarationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Comptes autorité (docs/regles-et-parcours.md, sections 2 et 14) : créés
 * uniquement par l'admin, pour que personne ne puisse usurper un statut
 * officiel (police, gendarmerie).
 */
class AuthorityController extends Controller
{
    public function index(): View
    {
        return view('admin.authorities', [
            'authorities' => User::where('role', Role::Authority)->withCount('declarations')->orderBy('authority_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('authority', [
            'authority_name' => ['required', 'string', 'max:150'],
            // Code court et stable (ex. police-ouagadougou), unique
            'authority_code' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('users', 'authority_code')],
            'city' => ['required', Rule::in(config('geska.cities'))],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'authority_code.regex' => 'Le code ne contient que des minuscules, des chiffres et des tirets (ex. police-ouagadougou).',
        ]);

        $authority = new User([
            'city' => $data['city'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        // Rôle et identité officielle : jamais assignables en masse
        $authority->forceFill([
            'role' => Role::Authority,
            'authority_name' => $data['authority_name'],
            'authority_code' => $data['authority_code'],
            'email_verified_at' => now(),
        ])->save();
        AdminAction::record('authority.created', $authority->authority_name.' ('.$authority->email.')');

        return back()->with('status', "Compte « {$authority->authority_name} » créé. Transmettez l'email et le mot de passe au service concerné.");
    }

    /**
     * Identité officielle du service (nom, code, ville) : modifiable par l'admin
     * uniquement, jamais par le service lui-même (section 15).
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isAuthority(), 404);

        $data = $request->validateWithBag('authorityEdit', [
            'authority_name' => ['required', 'string', 'max:150'],
            'authority_code' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('users', 'authority_code')->ignore($user->id)],
            'city' => ['required', Rule::in(config('geska.cities'))],
        ], [
            'authority_code.regex' => 'Le code ne contient que des minuscules, des chiffres et des tirets (ex. police-ouagadougou).',
        ]);

        $user->forceFill($data)->save();
        AdminAction::record('authority.updated', $user->authority_name.' ('.$user->email.')');

        return back()->with('status', "Compte « {$user->authority_name} » mis à jour.");
    }

    /**
     * Nouveau mot de passe choisi par l'admin (service qui a perdu le sien, compte
     * compromis) : les sessions ouvertes du service sont fermées.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isAuthority(), 404);

        $data = $request->validateWithBag('authorityPassword', [
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
        AdminAction::record('authority.password_reset', $user->authority_name.' ('.$user->email.')');

        return back()->with('status', "Mot de passe de « {$user->authority_name} » réinitialisé. Transmettez-le au service.");
    }

    /** Supprime le compte et ses signalements officiels ; refusé pendant une restitution */
    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->isAuthority(), 404);

        if ($user->declarations()->where('status', DeclarationStatus::InProgress)->exists()) {
            return back()->withErrors(['status' => 'Une restitution est en cours avec ce service : attendez qu\'elle soit terminée.']);
        }

        [$name, $email] = [$user->authority_name, $user->email];
        DB::transaction(function () use ($user) {
            $user->declarations()->withTrashed()->get()->each->forceDelete(); // photos effacées du disque
            $user->delete();
        });
        AdminAction::record('authority.deleted', $name.' ('.$email.')');

        return back()->with('status', "Compte « {$name} » supprimé.");
    }
}
