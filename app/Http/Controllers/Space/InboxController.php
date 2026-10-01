<?php

namespace App\Http\Controllers\Space;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Support\Inbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/**
 * Boîte de réception (docs/regles-et-parcours.md, sections 9, 10 et 12) :
 * onglets Tout / Notifications / Messages. Une notification mène à l'objet
 * concerné ; un message (« Contacter ») se lit ici et on y répond par email —
 * l'expéditeur n'a jamais vu mon email, moi je vois le sien.
 */
class InboxController extends Controller
{
    public const PER_PAGE = 20;

    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = array_key_exists((string) $request->query('onglet'), Inbox::TABS) ? $request->query('onglet') : 'tout';

        $items = Inbox::items($user, $tab);
        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('space.inbox', [
            'tab' => $tab,
            'unread' => Inbox::unreadCounts($user),
            'items' => (new LengthAwarePaginator($items->forPage($page, self::PER_PAGE)->values(), $items->count(), self::PER_PAGE, $page, [
                'path' => $request->url(),
            ]))->withQueryString(),
        ]);
    }

    public function markMessageRead(Request $request, ContactMessage $message): RedirectResponse
    {
        // Uniquement un message reçu au sujet d'une de mes déclarations
        abort_unless($message->declaration?->user_id === $request->user()->id, 403);

        Inbox::markMessageRead($request->user(), $message);

        return back();
    }

    /**
     * Message abusif (arnaque, harcèlement...) : signalé à l'équipe GesKa, qui
     * ne lit que les messages signalés (docs/regles-et-parcours.md, section 9).
     */
    public function reportMessage(Request $request, ContactMessage $message): RedirectResponse
    {
        abort_unless($message->declaration?->user_id === $request->user()->id, 403);

        $data = $request->validateWithBag('report'.$message->id, [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        if (! $message->reported_at) {
            $message->forceFill(['reported_at' => now(), 'report_reason' => $data['reason']])->save();
        }
        Inbox::markMessageRead($request->user(), $message);

        return back()->with('status', "Message signalé à l'équipe GesKa. Ne répondez pas à son expéditeur.");
    }
}
