<?php

namespace App\Http\Controllers\Space;

use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Http\Controllers\Controller;
use App\Models\Declaration;
use App\Models\OwnershipTransfer;
use App\Enums\TransferStatus;
use App\Models\User;
use App\Services\MatchFinder;
use App\Services\ObjectConsultation;
use App\Support\BrowseFilters;
use App\Support\Space;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Listes de l'espace citoyen, en cartes (docs/regles-et-parcours.md, sections 4, 5 et 12).
 * Chaque objet n'apparaît qu'à un endroit : C'est à moi ne liste que les objets
 * que le citoyen a en main. Une fiche dont l'objet est déclaré perdu quitte la
 * liste (l'objet est dans Objets perdus) et y revient une fois retrouvé ou restitué.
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
            'intro' => 'Les objets en votre possession, avec leur preuve. Un objet déclaré perdu passe dans Objets perdus, puis revient ici une fois retrouvé.',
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

    /** Textes de l'autorité : signalements perdus / volés, saisis / trouvés */
    private const AUTHORITY_TEXTS = [
        'lost' => [
            'title' => 'Perdus / volés',
            'intro' => 'Les objets signalés perdus ou volés par votre service, avec leurs correspondances.',
            'empty' => 'Aucun signalement en cours',
        ],
        'found' => [
            'title' => 'Saisis / trouvés',
            'intro' => 'Les objets saisis ou déposés auprès de votre service, en attente de leur propriétaire.',
            'empty' => 'Aucun objet saisi ou trouvé en attente',
        ],
        'returned' => [
            'title' => 'Objets restitués',
            'intro' => 'Les objets saisis ou trouvés que votre service a rendus à leur propriétaire.',
            'empty' => 'Aucun objet restitué pour le moment',
        ],
    ];

    /** Textes et type d'une liste, selon l'espace (citoyen ou autorité) */
    private static function listConfig(string $list): array
    {
        $config = self::LISTS[$list];

        return auth()->user()->isAuthority() ? [...$config, ...(self::AUTHORITY_TEXTS[$list] ?? [])] : $config;
    }

    /** Cartes du citoyen : 4 lignes de 3 */
    public const PER_PAGE_CARDS = 12;

    public function index(Request $request, string $list, MatchFinder $matchFinder): View
    {
        $config = self::listConfig($list);
        $isAuthority = $request->user()->isAuthority();
        // Autorité : tableau filtrable (recherche par numéro, catégorie, ville, tri)
        $filters = $isAuthority ? $request->validate(BrowseFilters::rules()) : [];

        $query = $request->user()->declarations()
            ->ofType($config['type'])
            ->with(['restitutionAsLost.foundDeclaration.user', 'restitutionAsFound.lostDeclaration.user', 'mineDeclaration']);

        // Pertes closes qui ne sont pas (ou plus) dans C'est à moi (pièce d'identité, objet
        // restitué sans photo ou sans numéro, objet cédé depuis) : bloc "Pertes clôturées" à part
        $user = $request->user();
        $closed = $list === 'lost'
            ? (clone $query)->whereIn('status', [DeclarationStatus::Found, DeclarationStatus::Returned])
                ->where(fn (Builder $q) => $q->whereNull('mine_declaration_id')
                    ->orWhereHas('mineDeclaration', fn (Builder $r) => $r->where('user_id', '!=', $user->id)))
                ->latest()->get()
            : collect();

        match ($list) {
            // Liste principale : seulement les pertes en cours
            'lost' => $query->whereIn('status', [DeclarationStatus::Searching, DeclarationStatus::InProgress]),
            // Seulement les objets en main : une fiche déclarée perdue n'y est plus
            'mine' => $query->where('status', DeclarationStatus::Owned),
            'found' => $query->whereIn('status', [DeclarationStatus::Found, DeclarationStatus::InProgress]),
            'returned' => $query->where('status', DeclarationStatus::Returned),
            default => null,
        };

        $declarations = BrowseFilters::apply($query, $filters, searchIdentifiers: true)
            ->paginate($isAuthority ? BrowseFilters::PER_PAGE_TABLE : self::PER_PAGE_CARDS)
            ->withQueryString();

        // Correspondances possibles des pertes encore recherchées (section 6), page affichée seulement
        foreach ($declarations as $declaration) {
            $declaration->setRelation('matches', $declaration->status === DeclarationStatus::Searching
                ? $matchFinder->find($declaration)
                : collect());
        }

        return view('space.declarations.index', [
            'list' => $list,
            'type' => $config['type'],
            'closed' => $closed,
            'filters' => $filters,
            'asTable' => $isAuthority,
            'texts' => $config,
            'declarations' => $declarations,
            // C'est à moi : cessions reçues à accepter, et objets cédés (section 5 bis)
            'incomingTransfers' => $list === 'mine'
                ? OwnershipTransfer::open()->where('to_user_id', $user->id)->with('declaration')->latest()->get()
                : collect(),
            'givenTransfers' => $list === 'mine'
                ? OwnershipTransfer::where('from_user_id', $user->id)->where('status', TransferStatus::Accepted)->with('declaration')->latest('responded_at')->get()
                : collect(),
        ]);
    }

    /**
     * Page détails d'un objet : informations, correspondances, restitution,
     * actions et historique. Seul son auteur y accède (DeclarationPolicy).
     */
    public function show(Declaration $declaration, MatchFinder $matchFinder): View
    {
        Gate::authorize('view', $declaration);

        $declaration->load(['restitutionAsLost.foundDeclaration.user', 'restitutionAsFound.lostDeclaration.user', 'mineDeclaration']);
        $list = self::listOf($declaration);
        $isRecord = $declaration->type === DeclarationType::Mine;

        return view('space.declarations.show', [
            'declaration' => $declaration,
            'list' => $list,
            'listTitle' => self::listConfig($list)['title'],
            'history' => $declaration->objectHistory(),
            // Vérifications du numéro par d'autres personnes, sur 7 jours (section 8)
            'verifications' => ObjectConsultation::stats($declaration),
            // Correspondances possibles d'une perte encore recherchée (section 6)
            'matches' => $declaration->status === DeclarationStatus::Searching ? $matchFinder->find($declaration) : collect(),
            // Fiche perdue : sa perte en cours ; fiche active : sa dernière perte (pré-remplit "Je l'ai perdu")
            'activeLoss' => $isRecord && $declaration->status === DeclarationStatus::Lost
                ? $declaration->lossDeclarations()->activeLoss()->latest('id')->first()
                : null,
            // Après une cession, les pertes de l'ancien propriétaire restent dans l'historique, jamais dans ce formulaire
            'lastLoss' => $isRecord && $declaration->status === DeclarationStatus::Owned
                ? $declaration->lossDeclarations()->where('user_id', $declaration->user_id)->latest('id')->first()
                : null,
            // Cession proposée par le propriétaire, en attente de réponse (section 5 bis)
            'openTransfer' => $isRecord ? $declaration->openTransfer() : null,
            // Objet trouvé : la suppression demande une raison
            'deletionReasons' => self::foundDeletionReasons(auth()->user()),
        ]);
    }

    /**
     * Raisons proposées pour supprimer un objet trouvé (docs/regles-et-parcours.md,
     * section 4). « Autre » demande une précision écrite.
     *
     * @return array<string, string>
     */
    public static function foundDeletionReasons(User $user): array
    {
        return array_filter([
            'returned' => "Je l'ai rendu directement à son propriétaire",
            // Une autorité est elle-même la police ou la gendarmerie
            'authority' => $user->isAuthority() ? null : "Je l'ai remis à la police ou à la gendarmerie",
            'mistake' => "Je me suis trompé en le déclarant",
            'other' => 'Autre raison',
        ]);
    }

    public function destroy(Request $request, Declaration $declaration): RedirectResponse
    {
        Gate::authorize('delete', $declaration);

        $list = self::listOf($declaration);

        // Objet trouvé : la raison est obligatoire, et l'équipe la retrouve dans sa corbeille
        // (restaurable geska.trash_days jours, puis effacé) : quelqu'un cherche peut-être cet objet
        if ($declaration->type === DeclarationType::Found) {
            $reasons = self::foundDeletionReasons($request->user());
            $data = $request->validateWithBag('deleteFound', [
                'reason' => ['required', Rule::in(array_keys($reasons))],
                'details' => [$request->input('reason') === 'other' ? 'required' : 'nullable', 'string', 'min:10', 'max:400'],
            ], [
                'reason.required' => 'Indiquez pourquoi vous supprimez cet objet.',
                'details.required' => 'Précisez la raison.',
            ]);

            $reason = $data['reason'] === 'other'
                ? $data['details']
                : $reasons[$data['reason']].(filled($data['details'] ?? null) ? ' — '.$data['details'] : '');
            $declaration->forceFill(['deletion_reason' => 'Supprimé par le déclarant : '.$reason])->save();
            $declaration->delete();

            return redirect(Space::route($list))->with('status', 'Déclaration supprimée. Merci d\'avoir indiqué la raison.');
        }

        $declaration->forceDelete(); // par son auteur : définitif (la corbeille est celle de l'admin)

        // Jamais "back()" : la page détails de l'objet n'existe plus
        return redirect(Space::route($list))->with('status', 'Déclaration supprimée.');
    }

    /** Liste où apparaît la déclaration (menu actif, lien de retour) */
    private static function listOf(Declaration $declaration): string
    {
        return match ($declaration->type) {
            DeclarationType::Lost => 'lost',
            // Fiche dont l'objet est perdu : elle n'est plus dans C'est à moi
            DeclarationType::Mine => $declaration->status === DeclarationStatus::Lost ? 'lost' : 'mine',
            DeclarationType::Found => $declaration->status === DeclarationStatus::Returned ? 'returned' : 'found',
        };
    }
}
