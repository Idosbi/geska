<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RestitutionStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Restitution;
use App\Services\RestitutionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Restitutions bloquées (docs/regles-et-parcours.md, section 14) : si le
 * propriétaire ne confirme jamais avoir récupéré son objet, le trouveur reste
 * bloqué. L'admin annule la restitution ou la clôture à la place du
 * propriétaire, avec un motif transmis aux deux parties.
 */
class RestitutionController extends Controller
{
    public function index(Request $request): View
    {
        $all = $request->query('onglet') === 'toutes';

        return view('admin.restitutions', [
            'all' => $all,
            'staleCount' => Restitution::stale()->count(),
            'pendingCount' => Restitution::where('status', RestitutionStatus::Pending)->count(),
            'restitutions' => ($all ? Restitution::where('status', RestitutionStatus::Pending) : Restitution::stale())
                ->with(['lostDeclaration.user', 'foundDeclaration.user'])
                ->oldest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function cancel(Request $request, Restitution $restitution, RestitutionService $service): RedirectResponse
    {
        $reason = $this->reason($request);
        $subject = $this->subject($restitution);
        $service->cancel($request->user(), $restitution, $reason);
        AdminAction::record('restitution.cancelled', $subject, $reason);

        return back()->with('status', 'Restitution annulée : les deux parties ont été prévenues.');
    }

    public function close(Request $request, Restitution $restitution, RestitutionService $service): RedirectResponse
    {
        $reason = $this->reason($request);
        $service->forceComplete($request->user(), $restitution, $reason);
        AdminAction::record('restitution.closed', $this->subject($restitution), $reason);

        return back()->with('status', 'Restitution clôturée : les deux parties ont été prévenues.');
    }

    /** « iPhone 14 » entre le propriétaire et celui qui l'a trouvé, pour le journal */
    private function subject(Restitution $restitution): string
    {
        return '« '.$restitution->lostDeclaration->title.' » — '.$restitution->lostDeclaration->user->name.' / '.$restitution->foundDeclaration->user->name;
    }

    private function reason(Request $request): string
    {
        return $request->validateWithBag('moderate', [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ])['reason'];
    }
}
