<?php

namespace App\Http\Controllers\Space;

use App\Enums\Category;
use App\Http\Controllers\Controller;
use App\Services\IdentifierVerification;
use App\Services\ObjectConsultation;
use App\Support\Identifier;
use App\Support\SpaceMenu;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Vue d'ensemble de l'espace citoyen (docs/regles-et-parcours.md, section 12) :
 * carte profil, vérification rapide d'un numéro, compteurs, dernières notifications.
 */
class OverviewController extends Controller
{
    public function __invoke(Request $request, IdentifierVerification $verification, ObjectConsultation $consultation): View
    {
        $user = $request->user();
        $result = null;

        // Vérification rapide : formulaire GET sur cette même page (?category=&identifier=)
        if ($request->filled('identifier')) {
            $data = $request->validate([
                'category' => ['required', Rule::enum(Category::class)],
                'identifier' => ['required', 'string', 'max:64'],
            ]);
            $category = Category::from($data['category']);

            if ($error = Identifier::error($category, $data['identifier'])) {
                return $this->view($user, null)->withErrors(['identifier' => $error]);
            }

            $result = $verification->verify($category, $data['identifier'], $user);
            $consultation->afterVerification($user, $result, (string) $request->ip()); // déclarant prévenu, message possible
        }

        return $this->view($user, $result);
    }

    private function view($user, $result): View
    {
        return view('space.overview', [
            'user' => $user,
            'counts' => SpaceMenu::counts($user),
            'recentNotifications' => $user->notifications()->latest()->limit(5)->get(),
            'result' => $result,
        ]);
    }
}
