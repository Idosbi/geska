<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Historique : journal chronologique de toutes les déclarations du citoyen,
 * tous types et statuts confondus (docs/regles-et-parcours.md, sections 5 et 12).
 * C'est ici que restent les pertes retrouvées ou restituées.
 */
class HistoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('citizen.history', [
            'declarations' => $request->user()->declarations()
                ->with(['restitutionAsLost', 'restitutionAsFound'])
                ->latest()
                ->get(),
        ]);
    }
}
