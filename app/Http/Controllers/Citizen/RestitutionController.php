<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Models\Declaration;
use App\Models\Restitution;
use App\Services\LossRecovery;
use App\Services\RestitutionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Actions sur le cycle de vie d'un objet (docs/regles-et-parcours.md, sections 5 à 7) :
 * correspondances, restitution à double validation, "Retrouvé" / "Remettre en recherche".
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

    public function markFound(Request $request, Declaration $declaration, LossRecovery $recovery): RedirectResponse
    {
        $suggestRecord = $recovery->markFound($request->user(), $declaration);

        $response = back()->with('status', 'Objet retrouvé : il est maintenant dans votre Historique.');

        // Pas de fiche C'est à moi : on propose de l'y enregistrer
        return $suggestRecord ? $response->with('suggest_record', $declaration->id) : $response;
    }

    public function reopen(Request $request, Declaration $declaration, LossRecovery $recovery): RedirectResponse
    {
        $recovery->reopen($request->user(), $declaration);

        return back()->with('status', 'Objet remis en recherche.');
    }
}
