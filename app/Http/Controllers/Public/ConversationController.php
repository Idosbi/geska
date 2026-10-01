<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Conversation d'un visiteur sans compte (docs/regles-et-parcours.md, section 9) :
 * il a écrit à un déclarant depuis « Parcourir » ou « Vérifier », et reçoit par
 * email un lien signé (middleware `signed`, routes/web.php) vers cette page, où il
 * lit les réponses et répond. Le lien ne donne accès qu'à cette conversation ; ni
 * nom ni coordonnées du déclarant n'y figurent.
 */
class ConversationController extends Controller
{
    public function show(ContactMessage $message): View
    {
        $root = $this->visitorThread($message);

        // Les réponses du déclarant sont lues par le visiteur
        $root->thread()
            ->filter(fn (ContactMessage $m) => ! $m->read_at && $m->isFromDeclarant($root))
            ->each(fn (ContactMessage $m) => $m->forceFill(['read_at' => now()])->save());

        return view('public.conversation', [
            'root' => $root,
            'replyUrl' => url()->signedRoute('conversation.reply', ['message' => $root->id]),
        ]);
    }

    public function reply(Request $request, ContactMessage $message, Conversation $conversation): RedirectResponse
    {
        $root = $this->visitorThread($message);

        $data = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $conversation->reply($root, null, $data['message']);

        return redirect(Conversation::visitorUrl($root))->with('status', 'Réponse envoyée : le déclarant est prévenu.');
    }

    /** Uniquement un fil ouvert par un visiteur sans compte, sur une déclaration encore en ligne */
    private function visitorThread(ContactMessage $message): ContactMessage
    {
        abort_if($message->parent_id || $message->sender_id || ! $message->declaration, 404);

        return $message->load('replies');
    }
}
