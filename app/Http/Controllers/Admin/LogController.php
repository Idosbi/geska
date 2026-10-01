<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Journal des actions de l'équipe (docs/regles-et-parcours.md, section 14) :
 * qui a fait quoi, sur qui, quand. En lecture seule.
 */
class LogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', Rule::in(array_keys(AdminAction::LABELS))],
        ]);

        $actions = AdminAction::query()
            ->when($filters['action'] ?? null, fn (Builder $q, string $action) => $q->where('action', $action))
            ->when($filters['q'] ?? null, function (Builder $q, string $search) {
                $like = '%'.addcslashes(trim($search), '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('subject', 'like', $like)
                    ->orWhere('details', 'like', $like)
                    ->orWhere('admin_email', 'like', $like));
            })
            ->latest()
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.log', ['actions' => $actions, 'filters' => $filters]);
    }
}
