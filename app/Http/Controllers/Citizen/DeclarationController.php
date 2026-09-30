<?php

namespace App\Http\Controllers\Citizen;

use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Http\Controllers\Controller;
use App\Models\Declaration;
use App\Services\MatchFinder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Listes de l'espace citoyen, en cartes (docs/regles-et-parcours.md, sections 4, 5 et 12).
 * Chaque objet n'apparaît qu'à un endroit, sauf une fiche C'est à moi perdue,
 * visible dans C'est à moi (badge "Perdu") ET dans Objets perdus.
 */
class DeclarationController extends Controller
{
    /** Textes et type de déclaration de chaque liste */
    private const LISTS = [
        'lost' => [
            'type' => DeclarationType::Lost,
            'title' => 'Objets perdus',
            'intro' => "Vos pertes en cours. Un objet retrouvé revient dans C'est à moi.",
            'empty' => 'Aucune perte en cours',
        ],
        'mine' => [
            'type' => DeclarationType::Mine,
            'title' => "C'est à moi",
            'intro' => 'Vos objets enregistrés comme vous appartenant, avec leur preuve de possession.',
            'empty' => 'Aucun objet enregistré comme vôtre',
        ],
        'found' => [
            'type' => DeclarationType::Found,
            'title' => 'Objets trouvés',
            'intro' => 'Les objets que vous avez trouvés et qui attendent leur propriétaire.',
            'empty' => 'Aucun objet trouvé en attente',
        ],
        'returned' => [
            'type' => DeclarationType::Found,
            'title' => 'Objets restitués',
            'intro' => 'Les objets que vous avez trouvés et rendus à leur propriétaire. Merci !',
            'empty' => 'Aucun objet restitué pour le moment',
        ],
    ];

    public function index(Request $request, string $list, MatchFinder $matchFinder): View
    {
        $config = self::LISTS[$list];

        $query = $request->user()->declarations()
            ->ofType($config['type'])
            ->latest()
            ->with(['restitutionAsLost.foundDeclaration.user', 'restitutionAsFound.lostDeclaration.user', 'mineDeclaration']);

        match ($list) {
            // Pertes en cours, et pertes closes sans fiche C'est à moi (pièce
            // d'identité, restitution pas encore enregistrée) pour ne rien perdre de vue
            'lost' => $query->where(fn (Builder $q) => $q
                ->whereIn('status', [DeclarationStatus::Searching, DeclarationStatus::InProgress])
                ->orWhereNull('mine_declaration_id')),
            'found' => $query->whereIn('status', [DeclarationStatus::Found, DeclarationStatus::InProgress]),
            'returned' => $query->where('status', DeclarationStatus::Returned),
            default => null,
        };

        $declarations = $query->get();

        // Correspondances possibles des pertes encore recherchées (section 6)
        foreach ($declarations as $declaration) {
            $declaration->setRelation('matches', $declaration->status === DeclarationStatus::Searching
                ? $matchFinder->find($declaration)
                : collect());
        }

        return view('citizen.declarations.index', [
            'list' => $list,
            'type' => $config['type'],
            'texts' => $config,
            'declarations' => $declarations,
        ]);
    }

    public function destroy(Request $request, Declaration $declaration): RedirectResponse
    {
        Gate::authorize('delete', $declaration);

        $declaration->delete();

        return back()->with('status', 'Déclaration supprimée.');
    }
}
