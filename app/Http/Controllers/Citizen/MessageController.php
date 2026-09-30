<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Messages reçus au sujet de mes déclarations, via le bouton "Contacter" du
 * site public (docs/regles-et-parcours.md, section 9). L'expéditeur n'a
 * jamais vu mon email ; moi je vois le sien pour pouvoir lui répondre.
 */
class MessageController extends Controller
{
    public function index(Request $request): View
    {
        return view('citizen.messages', [
            'messages' => ContactMessage::receivedBy($request->user())
                ->with('declaration')
                ->latest()
                ->get(),
        ]);
    }

    public function markRead(Request $request, ContactMessage $message): RedirectResponse
    {
        // Uniquement un message reçu au sujet d'une de mes déclarations
        abort_unless($message->declaration?->user_id === $request->user()->id, 403);

        $message->forceFill(['read_at' => now()])->save();

        return back();
    }
}
