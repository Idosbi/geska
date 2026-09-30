<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Messages envoyés à l'équipe GesKa (page Contact, Aide et support). On y
 * répond par email ; jamais les messages « Contacter » destinés aux déclarants.
 */
class MessageController extends Controller
{
    public function index(): View
    {
        return view('admin.messages', [
            'messages' => ContactMessage::forTeam()->with('sender')->latest()->paginate(20),
        ]);
    }

    public function markRead(ContactMessage $message): RedirectResponse
    {
        abort_if($message->declaration_id, 404);

        $message->forceFill(['read_at' => now()])->save();

        return back()->with('status', 'Message marqué comme lu.');
    }
}
