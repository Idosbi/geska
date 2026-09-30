<?php

namespace App\Http\Controllers\Citizen;

use App\Enums\DeclarationType;
use App\Http\Controllers\Controller;
use App\Models\Declaration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Listes Objets perdus / Objets trouvés / C'est à moi (cartes) et suppression
 * (docs/regles-et-parcours.md, sections 4, 5 et 12).
 */
class DeclarationController extends Controller
{
    /** Textes de chaque liste */
    private const LISTS = [
        'lost' => [
            'title' => 'Objets perdus',
            'intro' => 'Vos pertes en cours. Un objet retrouvé ou restitué passe dans votre Historique.',
            'empty' => 'Aucune perte en cours',
        ],
        'found' => [
            'title' => 'Objets trouvés',
            'intro' => 'Les objets que vous avez déclarés trouvés.',
            'empty' => 'Aucun objet trouvé déclaré',
        ],
        'mine' => [
            'title' => "C'est à moi",
            'intro' => 'Vos objets enregistrés comme vous appartenant, avec leur preuve de possession.',
            'empty' => 'Aucun objet enregistré comme vôtre',
        ],
    ];

    public function index(Request $request, DeclarationType $type): View
    {
        $query = $request->user()->declarations()->latest();

        // Objets perdus : seules les pertes en cours (section 5)
        $type === DeclarationType::Lost
            ? $query->activeLoss()
            : $query->ofType($type);

        return view('citizen.declarations.index', [
            'type' => $type,
            'texts' => self::LISTS[$type->value],
            'declarations' => $query->get(),
        ]);
    }

    public function destroy(Request $request, Declaration $declaration): RedirectResponse
    {
        Gate::authorize('delete', $declaration);

        $declaration->delete();

        return back()->with('status', 'Déclaration supprimée.');
    }
}
