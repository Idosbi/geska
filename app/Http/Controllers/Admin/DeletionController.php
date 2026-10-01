<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\User;
use App\Services\AccountDeletion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Demandes de suppression de compte (docs/regles-et-parcours.md, sections 11 et 14) :
 * valider (compte et déclarations supprimés) ou refuser avec un motif.
 */
class DeletionController extends Controller
{
    public function index(AccountDeletion $deletion): View
    {
        $users = User::whereNotNull('deletion_requested_at')
            ->withCount('declarations')
            ->oldest('deletion_requested_at')
            ->get();

        return view('admin.deletions', [
            'users' => $users,
            // La situation a pu changer depuis la demande (restitution lancée...)
            'blockers' => $users->mapWithKeys(fn (User $u) => [$u->id => $deletion->blockers($u)]),
        ]);
    }

    public function approve(User $user, AccountDeletion $deletion): RedirectResponse
    {
        [$name, $email] = [$user->name, $user->email];
        $deletion->approve($user);
        AdminAction::record('deletion.approved', $name.' ('.$email.')');

        return back()->with('status', "Compte de {$name} supprimé. Un email de confirmation lui a été envoyé.");
    }

    public function refuse(Request $request, User $user, AccountDeletion $deletion): RedirectResponse
    {
        abort_unless($user->deletion_requested_at, 404);

        $data = $request->validateWithBag('refuse', [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        $deletion->refuse($user, $data['reason']);
        AdminAction::record('deletion.refused', $user->name.' ('.$user->email.')', $data['reason']);

        return back()->with('status', "Demande de {$user->name} refusée : le motif lui a été transmis.");
    }
}
