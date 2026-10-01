<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Declaration;
use App\Notifications\ContactMessageReceived;
use App\Services\ObjectConsultation;
use App\Support\BrowseFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * « Parcourir » les objets perdus et trouvés, et « Contacter » un déclarant
 * (docs/regles-et-parcours.md, sections 9 et 13). Jamais de numéro ni de nom
 * de déclarant : on le contacte par un message relayé par GesKa.
 */
class BrowseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(BrowseFilters::rules());

        return view('public.browse', [
            'declarations' => BrowseFilters::query($filters)->paginate(BrowseFilters::PER_PAGE)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    /**
     * « Contacter » : le message ouvre une conversation avec le déclarant, qui
     * se poursuit sur GesKa sans échange d'adresse email (App\Services\Conversation).
     * Limité en fréquence (routes/web.php) contre le spam.
     */
    public function contact(Request $request, Declaration $declaration, ObjectConsultation $consultation): RedirectResponse
    {
        $user = $request->user();

        // Objet visible dans Parcourir, ou numéro exact vérifié par l'expéditeur (section 8)
        abort_unless(
            Declaration::browsable()->whereKey($declaration->id)->exists()
                || $consultation->canContact($user, $declaration),
            404,
        );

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
