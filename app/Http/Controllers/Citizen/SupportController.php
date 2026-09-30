<?php

namespace App\Http\Controllers\Citizen;

use App\Enums\TestimonialStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\AccountDeletion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Dernières pages de l'espace citoyen (docs/regles-et-parcours.md, sections 11 et 12) :
 * Mon avis, Aide et support, demande de suppression du compte.
 */
class SupportController extends Controller
{
    // ----- Mon avis -----

    public function testimonials(Request $request): View
    {
        return view('citizen.testimonial', [
            'testimonials' => $request->user()->testimonials()->latest()->get(),
        ]);
    }

    /** Publié immédiatement ; l'admin peut le masquer ensuite */
    public function storeTestimonial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'message' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $testimonial = $request->user()->testimonials()->make($data);
        $testimonial->status = TestimonialStatus::Published;
        $testimonial->save();

        return back()->with('status', 'Merci pour votre avis ! Il est publié sur la page d\'accueil.');
    }

    // ----- Aide et support -----

    public function help(): View
    {
        return view('citizen.help');
    }

    /** Message à l'équipe GesKa : nom et email repris du compte, jamais du formulaire */
    public function contactTeam(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $user = $request->user();
        $message = new ContactMessage([
            'sender_name' => $user->name,
            'sender_email' => $user->email,
            'message' => $data['message'],
        ]);
        $message->sender()->associate($user);
        $message->save();

        return back()->with('status', "Votre message a été envoyé à l'équipe GesKa. Nous vous répondrons par email.");
    }

    // ----- Supprimer mon compte -----

    public function deletion(Request $request, AccountDeletion $deletion): View
    {
        return view('citizen.account-deletion', [
            'user' => $request->user(),
            'blockers' => $deletion->blockers($request->user()),
        ]);
    }

    public function requestDeletion(Request $request, AccountDeletion $deletion): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        if ($blockers = $deletion->blockers($user)) {
            throw ValidationException::withMessages(['password' => $blockers[0]]);
        }

        $deletion->request($user);

        return back()->with('status', "Votre demande de suppression a été envoyée. L'équipe GesKa va la traiter.");
    }

    public function cancelDeletion(Request $request, AccountDeletion $deletion): RedirectResponse
    {
        $deletion->cancel($request->user());

        return back()->with('status', 'Votre demande de suppression a été annulée.');
    }
}
