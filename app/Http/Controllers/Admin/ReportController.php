<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Messages « Contacter » signalés comme abusifs par leur destinataire
 * (docs/regles-et-parcours.md, sections 9 et 14). L'équipe ne lit que ceux-là,
 * jamais les autres messages entre utilisateurs. Elle classe le signalement ou
 * supprime le message ; pour l'expéditeur, elle passe par sa fiche (suspension).
 */
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $all = $request->query('onglet') === 'tous';

        return view('admin.reports', [
            'all' => $all,
            'pendingCount' => ContactMessage::pendingReport()->count(),
            'messages' => ContactMessage::query()
                ->when($all, fn ($q) => $q->whereNotNull('reported_at'), fn ($q) => $q->pendingReport())
                ->with(['sender', 'parent', 'declaration' => fn ($q) => $q->withTrashed()->with('user')])
                ->latest('reported_at')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    /** Signalement classé : le message reste dans la boîte de son destinataire */
    public function handle(ContactMessage $message): RedirectResponse
    {
        abort_unless($message->reported_at, 404);

        $message->forceFill(['report_handled_at' => now()])->save();
        AdminAction::record('report.handled', $this->subject($message), $message->report_reason);

        return back()->with('status', 'Signalement traité.');
    }

    /** Message abusif retiré de la boîte de son destinataire */
    public function destroy(ContactMessage $message): RedirectResponse
    {
        abort_unless($message->reported_at, 404);

        $subject = $this->subject($message);
        $details = mb_substr($message->message, 0, 500);
        $message->delete();
        AdminAction::record('report.message_deleted', $subject, $details);

        return back()->with('status', 'Message supprimé.');
    }

    private function subject(ContactMessage $message): string
    {
        return 'Message de '.$message->sender_name.' ('.$message->sender_email.')';
    }
}
