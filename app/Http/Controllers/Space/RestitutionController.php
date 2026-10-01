<?php

namespace App\Http\Controllers\Space;

use App\Enums\Category;
use App\Http\Controllers\Controller;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Services\LossRecovery;
use App\Services\RestitutionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Actions sur le cycle de vie d'un objet, depuis sa fenêtre de détail
 * (docs/regles-et-parcours.md, sections 5 à 7) : correspondances, restitution
 * (confirmée par le seul propriétaire), "Je l'ai retrouvé" / "Je l'ai perdu".
 * Les règles sont dans RestitutionService et LossRecovery.
 */
class RestitutionController extends Controller
{
    public function dismiss(Request $request, Declaration $declaration, Declaration $found, RestitutionService $service): RedirectResponse
    {
        $service->dismiss($request->user(), $declaration, $found);

        return back()->with('status', 'Correspondance écartée : elle ne vous sera plus proposée.');
    }

    public function claim(Request $request, Declaration $declaration, Declaration $found, RestitutionService $service): RedirectResponse
    {
        $service->initiate($request->user(), $declaration, $found);

        return back()->with('status', 'Restitution lancée : convenez d\'un lieu de remise, puis confirmez ici dès que vous avez récupéré votre objet.');
    }

    /**
     * « J'ai récupéré mon objet » : le propriétaire seul, et la restitution est
     * terminée. Il peut laisser un mot à la personne qui avait trouvé son objet.
     */
    public function confirm(Request $request, Restitution $restitution, RestitutionService $service): RedirectResponse
    {
        $service->confirm($request->user(), $restitution, $this->note($request));

        return back()->with('status', 'Restitution terminée : vous avez confirmé avoir récupéré votre objet.'.$this->noteSent($request));
    }

    /** « Je l'ai retrouvé », rendu par la personne qui l'avait trouvé : terminé directement */
    public function recover(Request $request, Declaration $declaration, Declaration $found, RestitutionService $service): RedirectResponse
    {
        $service->recover($request->user(), $declaration, $found, $this->note($request));

        return back()->with('status', 'Objet récupéré : la restitution est terminée, la personne qui l\'avait trouvé est prévenue.'.$this->noteSent($request));
    }

    /** Mot facultatif du propriétaire à la personne qui avait trouvé son objet */
    private function note(Request $request): ?string
    {
        return $request->validateWithBag('restitutionNote', [
            'message' => ['nullable', 'string', 'max:1000'],
        ])['message'] ?? null;
    }

    private function noteSent(Request $request): string
    {
        return $request->filled('message') ? ' Votre message lui a été transmis.' : '';
    }

    /** "Je l'ai retrouvé" : photo et numéro demandés si la fiche C'est à moi doit être créée */
    public function markFound(Request $request, Declaration $declaration, LossRecovery $recovery): RedirectResponse
    {
        $request->validateWithBag('markFound'.$declaration->id, [
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('geska.photo_max_kb')],
            'identifier' => ['nullable', 'string', 'max:64'],
        ]);

        $record = $recovery->markFound($request->user(), $declaration, $request->file('photo'), $request->input('identifier'));

        return back()->with('status', match (true) {
            (bool) $record => "Objet retrouvé : il est de nouveau dans C'est à moi.",
            $declaration->category === Category::IdDocument => 'Pièce marquée retrouvée.',
            // Numéro déjà enregistré par un autre compte : pas de fiche C'est à moi
            default => 'Objet marqué retrouvé.',
        });
    }

    /** "Je l'ai perdu" sur une fiche C'est à moi, avec la date et le lieu de la perte */
    public function loseAgain(Request $request, Declaration $declaration, LossRecovery $recovery): RedirectResponse
    {
        $place = $request->validateWithBag('loseAgain'.$declaration->id, [
            'event_date' => ['required', 'date', 'before_or_equal:today'],
            'city' => ['required', Rule::in(config('geska.cities'))],
            'location' => ['required', 'string', 'max:190'],
        ]);

        $recovery->loseAgain($request->user(), $declaration, $place);

        return back()->with('status', 'Objet déclaré perdu : il apparaît dans Objets perdus.');
    }
}
