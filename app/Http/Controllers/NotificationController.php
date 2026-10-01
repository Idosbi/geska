<?php

namespace App\Http\Controllers;

use App\Notifications\ContactMessageReceived;
use App\Support\Inbox;
use App\Support\Space;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Cloche de la barre du haut (tous les espaces) et « Notifications récentes » :
 * un clic ouvre la notification dans la boîte de réception, où on la lit avant de
 * choisir « Voir l'objet » — même comportement partout. "Tout marquer lu".
 * Contenu d'une notification (colonne data) : title, message, link.
 */
class NotificationController extends Controller
{
    public function open(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();
        // Uniquement parmi les notifications de l'utilisateur connecté
        $notification = $user->notifications()->findOrFail($id);

        // L'admin n'a pas de boîte de réception : lue, puis son lien
        if ($user->isAdmin()) {
            $notification->markAsRead();

            return redirect($notification->data['link'] ?? route('dashboard'));
        }

        // « Nouveau message » : la boîte montre le message lui-même, pas sa notification
        $messageId = $notification->type === ContactMessageReceived::class ? ($notification->data['contact_message_id'] ?? null) : null;

        return redirect(Space::route('inbox', ['ouvrir' => $messageId ? 'm-'.$messageId : 'n-'.$notification->id]));
    }

    /** Notifications et messages reçus (boîte de réception) */
    public function markAllRead(Request $request): RedirectResponse
    {
        Inbox::markAllRead($request->user());

        return back();
    }
}
