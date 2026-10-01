<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeclarationType;
use App\Enums\RestitutionStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Restitution;
use App\Models\User;
use App\Services\AccountSuspension;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Utilisateurs (docs/regles-et-parcours.md, section 14) : liste des citoyens,
 * fiche (déclarations, restitutions, avis), suspension / réactivation, export.
 * Les comptes autorité se gèrent dans « Comptes autorité » (qui les suspend
 * aussi par ici).
 */
class UserController extends Controller
{
    public const STATES = ['actifs' => 'Actifs', 'suspendus' => 'Suspendus', 'suppression' => 'Suppression demandée'];

    public function index(Request $request): View
    {
        [$filters, $query] = $this->filtered($request);

        return view('admin.users.index', [
            'users' => $query->paginate(25)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    /** Export CSV des citoyens, avec les filtres de la liste */
    public function export(Request $request): StreamedResponse
    {
        [, $query] = $this->filtered($request);
        AdminAction::record('export.users', $query->count().' citoyens');

        return Csv::download('geska-citoyens-'.now()->format('Y-m-d').'.csv',
            ['Prénom', 'Nom', 'Email', 'Téléphone', 'WhatsApp', 'Ville', 'Déclarations', 'Inscrit le', 'État'],
            $query->lazy()->map(fn (User $u) => [
                $u->first_name, $u->last_name, $u->email, $u->phone, $u->phone_is_whatsapp ? 'oui' : 'non', $u->city,
                $u->declarations_count, $u->created_at->format('d/m/Y'),
                match (true) {
                    $u->isSuspended() => 'Suspendu',
                    (bool) $u->deletion_requested_at => 'Suppression demandée',
                    default => 'Actif',
                },
            ]));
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

    /** Citoyen ou compte autorité */
    public function suspend(Request $request, User $user, AccountSuspension $suspension): RedirectResponse
    {
        $data = $request->validateWithBag('suspend', ['reason' => ['required', 'string', 'min:10', 'max:500']]);

        $suspension->suspend($user, $data['reason']);
        AdminAction::record('user.suspended', $user->name.' ('.$user->email.')', $data['reason']);

        return back()->with('status', "Compte de {$user->name} suspendu : il a été prévenu par email.");
    }

    public function reactivate(User $user, AccountSuspension $suspension): RedirectResponse
    {
        $suspension->reactivate($user);
        AdminAction::record('user.reactivated', $user->name.' ('.$user->email.')');

        return back()->with('status', "Compte de {$user->name} réactivé.");
    }

    /**
     * @return array{0: array<string, string|null>, 1: Builder<User>} filtres validés et citoyens correspondants
     */
    private function filtered(Request $request): array
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'etat' => ['nullable', Rule::in(array_keys(self::STATES))],
            'city' => ['nullable', Rule::in(config('geska.cities'))],
        ]);

        $query = User::where('role', Role::Citizen)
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
            ->latest();

        return [$filters, $query];
    }
}
