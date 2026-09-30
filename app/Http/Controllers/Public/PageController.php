<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Support\Faq;
use App\Support\PublicStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pages d'information du site public (docs/regles-et-parcours.md, section 13) :
 * FAQ, À propos, Contact (message à l'équipe GesKa).
 */
class PageController extends Controller
{
    public function faq(): View
    {
        return view('public.faq', ['faq' => Faq::items()]);
    }

    public function about(): View
    {
        return view('public.about', ['stats' => PublicStats::all()]);
    }

    public function contact(): View
    {
        return view('public.contact');
    }

    /**
     * Message à l'équipe (sans déclaration) : lu par l'admin. Connecté, le nom
     * et l'email viennent du compte. Limité en fréquence (routes/web.php).
     */
    public function sendContact(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'sender_name' => $user ? ['prohibited'] : ['required', 'string', 'max:150'],
            'sender_email' => $user ? ['prohibited'] : ['required', 'email', 'max:190'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $message = new ContactMessage([
            'sender_name' => $user?->name ?? $data['sender_name'],
            'sender_email' => $user?->email ?? $data['sender_email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
        ]);
        $message->sender()->associate($user);
        $message->save();

        return back()->with('status', "Votre message a été envoyé à l'équipe GesKa. Nous vous répondrons par email.");
    }
}
