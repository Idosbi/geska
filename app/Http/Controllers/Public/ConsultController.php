<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Declaration;
use App\Services\ObjectConsultation;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Fiche d'un objet, consultable après vérification de son numéro exact
 * (docs/regles-et-parcours.md, sections 8 et 9) : nom du déclarant, jamais son
 * téléphone ni son email ; « Contacter » relayé par GesKa.
 */
class ConsultController extends Controller
{
    public function show(Request $request, Declaration $declaration, ObjectConsultation $consultation): View
    {
        abort_unless($consultation->canConsult($request->user(), $declaration), 403);

        $consultation->record($request->user(), $declaration);

        return view('public.consult', ['declaration' => $declaration->load('user')]);
    }
}
