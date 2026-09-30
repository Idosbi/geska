<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeclarationStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        return back()->with('status', "Compte « {$user->authority_name} » mis à jour.");
    }

    /** Supprime le compte et ses signalements officiels ; refusé pendant une restitution */
    public function destroy(User $user): RedirectResponse
    {
        abort_unless($user->isAuthority(), 404);

        if ($user->declarations()->where('status', DeclarationStatus::InProgress)->exists()) {
            return back()->withErrors(['status' => 'Une restitution est en cours avec ce service : attendez qu\'elle soit terminée.']);
        }

        $name = $user->authority_name;
        DB::transaction(function () use ($user) {
            $user->declarations()->get()->each->delete(); // photos effacées du disque
            $user->delete();
        });

        return back()->with('status', "Compte « {$name} » supprimé.");
    }
}
