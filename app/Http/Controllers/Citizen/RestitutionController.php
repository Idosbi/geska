<?php

namespace App\Http\Controllers\Citizen;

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
 * à double validation, "Je l'ai retrouvé" / "Je l'ai perdu".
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

        return back()->with('status', 'Restitution lancée : convenez d\'un lieu de remise, puis confirmez-la une fois l\'objet rendu en main propre.');
    }

    public function confirm(Request $request, Restitution $restitution, RestitutionService $service): RedirectResponse
    {
        $restitution = $service->confirm($request->user(), $restitution);

        return back()->with('status', $restitution->isCompleted()
            ? 'Restitution confirmée par les deux parties !'
            : "Confirmé — en attente de la confirmation de l'autre partie.");
    }

    /** "Je l'ai retrouvé" : photo et numéro demandés si la fiche C'est à moi doit être créée */
    public function markFound(Request $request, Declaration $declaration, LossRecovery $recovery): RedirectResponse
    {
        $request->validateWithBag('markFound'.$declaration->id, [
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('geska.photo_max_kb')],
            'identifier' => ['nullable', 'string', 'max:64'],
        ]);

        $record = $recovery->markFound($request->user(), $declaration, $request->file('photo'), $request->input('identifier'));

        return back()->with('status', $record
            ? "Objet retrouvé : il est de nouveau dans C'est à moi."
            : 'Pièce marquée retrouvée.');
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
