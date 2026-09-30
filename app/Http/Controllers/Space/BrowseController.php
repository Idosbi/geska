<?php

namespace App\Http\Controllers\Space;

use App\Enums\DeclarationType;
use App\Http\Controllers\Controller;
use App\Support\BrowseFilters;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * « Tous mes signalements » de l'autorité (docs/regles-et-parcours.md, section 15) :
 * pour le moment, uniquement les objets déclarés par son service — perdus / volés
 * et saisis / trouvés, tous statuts — en un seul tableau filtrable (recherche par
 * numéro, type, catégorie, ville, tri). Les objets des citoyens restent visibles
 * par la vérification d'un numéro.
 */
class BrowseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(BrowseFilters::rules());

        $query = $request->user()->declarations()
            ->whereIn('type', [DeclarationType::Lost, DeclarationType::Found])
            ->with(['restitutionAsLost', 'restitutionAsFound']);

        return view('space.browse', [
            'filters' => $filters,
            'declarations' => BrowseFilters::apply($query, $filters, searchIdentifiers: true)
                ->paginate(BrowseFilters::PER_PAGE_TABLE)
                ->withQueryString(),
        ]);
    }
}
