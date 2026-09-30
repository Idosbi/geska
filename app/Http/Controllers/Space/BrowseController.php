<?php

namespace App\Http\Controllers\Space;

use App\Http\Controllers\Controller;
use App\Support\BrowseFilters;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * « Parcourir » intégré à l'espace autorité (docs/regles-et-parcours.md,
 * sections 9 et 15) : mêmes objets et filtres que la page publique, avec en
 * plus la recherche et l'affichage du numéro, et les coordonnées du déclarant.
 */
class BrowseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(BrowseFilters::rules());

        return view('space.browse', [
            'filters' => $filters,
            'declarations' => BrowseFilters::query($filters, searchIdentifiers: true)
                ->with('user')
                ->paginate(BrowseFilters::PER_PAGE_TABLE)
                ->withQueryString(),
        ]);
    }
}
