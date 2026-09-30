<?php

namespace App\Http\Controllers;

use App\Support\Inbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Cloche de la barre du haut (tous les espaces) : ouvrir une notification la
 * marque comme lue puis mène à son lien ; "Tout marquer lu".
 * Contenu d'une notification (colonne data) : title, message, link.
 */
class NotificationController extends Controller
{
    public function open(Request $request, string $id): RedirectResponse
    {
        // Uniquement parmi les notifications de l'utilisateur connecté
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect($notification->data['link'] ?? route('dashboard'));
    }

    /** Notifications et messages reçus (boîte de réception) */
    public function markAllRead(Request $request): RedirectResponse
    {
        Inbox::markAllRead($request->user());

        return back();
    }
}
