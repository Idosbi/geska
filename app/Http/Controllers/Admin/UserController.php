<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeclarationType;
use App\Enums\RestitutionStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Restitution;
use App\Models\User;
use App\Services\AccountSuspension;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Utilisateurs (docs/regles-et-parcours.md, section 14) : liste des citoyens,
 * fiche (déclarations, restitutions, avis), suspension / réactivation.
 * Les comptes autorité se gèrent dans « Comptes autorité ».
 */
class UserController extends Controller
{
    public const STATES = ['actifs' => 'Actifs', 'suspendus' => 'Suspendus', 'suppression' => 'Suppression demandée'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'etat' => ['nullable', Rule::in(array_keys(self::STATES))],
            'city' => ['nullable', Rule::in(config('geska.cities'))],
        ]);

        $users = User::where('role', Role::Citizen)
            ->withCount('declarations')
            ->when($filters['q'] ?? null, function (Builder $q, string $search) {
                $like = '%'.addcslashes(trim($search), '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhereRaw("CONCAT_WS(' ', first_name, last_name) LIKE ?", [$like]));
            })
            ->when($filters['city'] ?? null, fn (Builder $q, string $city) => $q->where('city', $city))
            ->when($filters['etat'] ?? null, fn (Builder $q, string $state) => match ($state) {
                'actifs' => $q->whereNull('suspended_at'),
                'suspendus' => $q->whereNotNull('suspended_at'),
                'suppression' => $q->whereNotNull('deletion_requested_at'),
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'filters' => $filters]);
    }

    public function show(User $user): View
    {
        abort_unless($user->isCitizen(), 404);

        $declarations = $user->declarations()->with(['user', 'restitutionAsLost', 'restitutionAsFound'])->latest()->paginate(25);
        $ids = $user->declarations()->pluck('id');

        return view('admin.users.show', [
            'user' => $user,
            'declarations' => $declarations,
            'byType' => collect(DeclarationType::cases())->mapWithKeys(fn (DeclarationType $t) => [$t->label() => $user->declarations()->ofType($t)->count()]),
            'restitutions' => Restitution::where(fn ($q) => $q->whereIn('lost_declaration_id', $ids)->orWhereIn('found_declaration_id', $ids))
                ->where('status', RestitutionStatus::Completed)->count(),
            'testimonials' => $user->testimonials()->latest()->get(),
        ]);
    }

    public function suspend(Request $request, User $user, AccountSuspension $suspension): RedirectResponse
    {
        $data = $request->validateWithBag('suspend', ['reason' => ['required', 'string', 'min:10', 'max:500']]);

        $suspension->suspend($user, $data['reason']);

        return back()->with('status', "Compte de {$user->name} suspendu : il a été prévenu par email.");
    }

    public function reactivate(User $user, AccountSuspension $suspension): RedirectResponse
    {
        $suspension->reactivate($user);

        return back()->with('status', "Compte de {$user->name} réactivé.");
    }
}
