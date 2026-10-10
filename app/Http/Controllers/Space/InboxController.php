<?php

namespace App\Http\Controllers\Space;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\Conversation;
use App\Support\Inbox;
use App\Support\Space;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/**
 * Boîte de réception (docs/regles-et-parcours.md, sections 9, 10 et 12) :
 * onglets Tout / Notifications / Messages, présentés comme une messagerie — une
 * liste compacte, et l'élément ouvert à côté (?ouvrir=n-<id> ou m-<id>). Ouvrir
 * un élément le marque comme lu sans quitter la boîte : une notification propose
 * « Voir l'objet » ; une conversation (« Contacter ») se lit et se poursuit ici,
 * sans qu'aucun des deux participants ne voie l'email de l'autre.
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

        // Élément ouvert : cherché parmi ceux de l'utilisateur uniquement, marqué lu
        $selected = $request->filled('ouvrir')
            ? $items->first(fn ($item) => Inbox::key($item) === $request->query('ouvrir'))
            : null;
        if ($selected) {
            Inbox::markRead($user, $selected);
        }

        return view('space.inbox', [
            'tab' => $tab,
            'selected' => $selected,
            'unread' => Inbox::unreadCounts($user),
            'items' => (new LengthAwarePaginator($items->forPage($page, self::PER_PAGE)->values(), $items->count(), self::PER_PAGE, $page, [
                'path' => $request->url(),
            ]))->withQueryString(),
        ]);
    }

    /** Conversation marquée lue sans l'ouvrir (anciens liens ; l'ouvrir suffit) */
    public function markMessageRead(Request $request, ContactMessage $message): RedirectResponse
    {
        $root = $this->thread($request, $message);

        Inbox::markRead($request->user(), $root);

        return back();
    }

    /**
     * Répondre dans une conversation, sur GesKa : aucun des deux participants ne
     * voit l'email de l'autre (docs/regles-et-parcours.md, section 9).
     */
    public function reply(Request $request, ContactMessage $message, Conversation $conversation): RedirectResponse
    {
        $root = $this->thread($request, $message);

        $data = $request->validateWithBag('reply', [
            'message' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $conversation->reply($root, $request->user(), $data['message']);

        return redirect(Space::route('inbox', ['ouvrir' => Inbox::key($root)]))->with('status', 'Réponse envoyée.');
    }

    /**
     * Message abusif (arnaque, harcèlement...) : signalé à l'équipe GesKa, qui
     * ne lit que les messages signalés (docs/regles-et-parcours.md, section 9).
     * On ne signale qu'un message qu'on a reçu.
     */
    public function reportMessage(Request $request, ContactMessage $message): RedirectResponse
    {
        $root = $this->thread($request, $message);
        abort_unless($message->isAddressedTo($request->user(), $root), 403);

        $data = $request->validateWithBag('report'.$message->id, [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        if (! $message->reported_at) {
            $message->forceFill(['reported_at' => now(), 'report_reason' => $data['reason']])->save();
        }
        Inbox::markRead($request->user(), $root);

        return back()->with('status', "Message signalé à l'équipe GesKa. Ne répondez pas à son expéditeur.");
    }

    /** Premier message du fil de ce message ; introuvable (404) si l'utilisateur n'y participe pas */
    private function thread(Request $request, ContactMessage $message): ContactMessage
    {
        $root = $message->parent ?? $message;
        abort_unless($root->declaration && $root->involves($request->user()), 404);

        return $root;
    }
}
