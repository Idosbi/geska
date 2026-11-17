<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Notifications\ContactMessageReceived;
use App\Services\ObjectConsultation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * « Laisser un message » au déclarant d'un objet (docs/regles-et-parcours.md,
 * sections 8 et 9) : seulement après avoir vérifié son numéro exact, depuis le
 * résultat de « Vérifier » ou le formulaire de déclaration (numéro revendiqué).
 * Le message ouvre une conversation qui se poursuit sur GesKa, sans échange
 * d'adresse email (App\Services\Conversation). Limité en fréquence (routes/web.php).
 */
class DeclarantContactController extends Controller
{
    public function __invoke(Request $request, Declaration $declaration, ObjectConsultation $consultation): RedirectResponse
    {
        $user = $request->user();

        // Numéro exact vérifié par l'expéditeur ; sinon introuvable, comme un objet qui n'existe pas
        abort_unless($consultation->canContact($user, $declaration), 404);

        $data = $request->validateWithBag('contact', [
            // Connecté : nom et email du compte, jamais saisis
            'sender_name' => $user ? ['prohibited'] : ['required', 'string', 'max:150'],
            'sender_email' => $user ? ['prohibited'] : ['required', 'email', 'max:190'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        if ($user && $declaration->user_id === $user->id) {
            return back()->withErrors(['message' => "C'est votre propre déclaration."], 'contact')->withInput();
        }

        $message = new ContactMessage([
            'sender_name' => $user?->name ?? $data['sender_name'],
            'sender_email' => $user?->email ?? $data['sender_email'],
            'message' => $data['message'],
        ]);
        $message->declaration()->associate($declaration);
        $message->sender()->associate($user);
        $message->save();

        $declaration->user->notify(new ContactMessageReceived($message));

        return back()->with('status', $user
            ? 'Votre message a été transmis. La réponse arrivera dans votre boîte de réception.'
            : 'Votre message a été transmis. La réponse vous sera relayée par email, sans que vos adresses soient échangées.');
    }
}
