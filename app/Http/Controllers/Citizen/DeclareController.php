<?php

namespace App\Http\Controllers\Citizen;

use App\Enums\Category;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeclarationRequest;
use App\Services\CreateDeclaration;
use App\Support\Identifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Nouvelle déclaration depuis l'espace citoyen (docs/regles-et-parcours.md, sections 4, 5 et 12).
 *
 * GET /citoyen/declarer
 *   ?type=lost|found|mine   type fixé (depuis une liste) ; sans type : choix du type
 *   &from=overview|mine     origine (bouton Annuler, entrée de menu active)
 *   &from_mine=ID           perte d'un objet enregistré dans "C'est à moi" : formulaire pré-rempli
 */
class DeclareController extends Controller
{
    public function create(Request $request): View
    {
        $type = DeclarationType::tryFrom((string) $request->query('type'));
        $origin = $request->query('from');

        $fromMine = null;
        if ($type === DeclarationType::Lost && $request->filled('from_mine')) {
            $fromMine = $request->user()->declarations()
                ->ofType(DeclarationType::Mine)
                ->where('status', DeclarationStatus::Owned)
                ->find($request->integer('from_mine'));
        }

        // Objet perdu puis retrouvé, à enregistrer dans "C'est à moi" : formulaire
        // pré-rempli, photo de preuve à fournir (jamais pour une pièce d'identité)
        $fromLost = null;
        if ($type === DeclarationType::Mine && $request->filled('from_lost')) {
            $fromLost = $request->user()->declarations()
                ->ofType(DeclarationType::Lost)
                ->whereIn('status', [DeclarationStatus::Found, DeclarationStatus::Returned])
                ->where('category', '!=', Category::IdDocument)
                ->whereNull('mine_declaration_id')
                ->find($request->integer('from_lost'));
        }

        $fromOverview = ! $type || $origin === 'overview';
        $cancelRoute = match (true) {
            $fromOverview => 'citizen.home',
            $origin === 'mine' => 'citizen.mine',
            default => $type->value === 'lost' ? 'citizen.lost' : ($type->value === 'found' ? 'citizen.found' : 'citizen.mine'),
        };

        return view('citizen.declare', [
            'type' => $type,
            'fromOverview' => $fromOverview,
            'fromMine' => $fromMine,
            'fromLost' => $fromLost,
            'cancelRoute' => $cancelRoute,
            'active' => $fromOverview ? 'overview' : ($origin === 'mine' ? 'mine' : $type->value),
        ]);
    }

    public function store(StoreDeclarationRequest $request, CreateDeclaration $createDeclaration): RedirectResponse
    {
        $declaration = $createDeclaration->handle(
            $request->user(),
            $request->validated(),
            $request->file('photo'),
            $request->fromMine(),
            $request->fromLost(),
        );

        $listRoute = match ($declaration->type) {
            DeclarationType::Lost => 'citizen.lost',
            DeclarationType::Found => 'citizen.found',
            DeclarationType::Mine => 'citizen.mine',
        };

        return redirect()->route($listRoute)->with('status', 'Déclaration enregistrée.');
    }

    /**
     * Formulaire de perte : le numéro saisi correspond-il à une de MES fiches
     * "C'est à moi" actives ? (proposition "Utiliser ses informations").
     * Ne cherche jamais parmi les objets des autres.
     */
    public function lookupMine(Request $request): JsonResponse
    {
        $category = Category::tryFrom((string) $request->query('category'));
        $identifier = trim((string) $request->query('identifier'));
        if (! $category || $identifier === '') {
            return response()->json(['match' => null]);
        }

        $record = $request->user()->declarations()
            ->ofType(DeclarationType::Mine)
            ->where('status', DeclarationStatus::Owned)
            ->where('category', $category)
            ->where('identifier', Identifier::normalize($category, $identifier))
            ->first();

        return response()->json(['match' => $record ? ['id' => $record->id, 'title' => $record->title] : null]);
    }
}
