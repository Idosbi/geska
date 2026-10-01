<?php

namespace App\Http\Controllers\Space;

use App\Enums\Category;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\IdDocumentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeclarationRequest;
use App\Models\Declaration;
use App\Services\CreateDeclaration;
use App\Services\ObjectConsultation;
use App\Services\VerificationOutcome;
use App\Services\VerificationResult;
use App\Support\Identifier;
use App\Support\Space;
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
        // Une autorité ne déclare jamais "C'est à moi" : retour au choix du type
        if ($type === DeclarationType::Mine && ! $request->user()->isCitizen()) {
            $type = null;
        }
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
        $cancelRoute = Space::routeName(match (true) {
            $fromOverview => 'home',
            $origin === 'mine' => 'mine',
            default => $type->value,
        });

        return view('space.declare', [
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

        return redirect(Space::route($declaration->type->value))->with('status', 'Déclaration enregistrée.');
    }

    /**
     * Vérification du numéro dès sa saisie dans le formulaire (section 8) : est-il
     * déjà revendiqué par un autre compte ? Même règle que StoreDeclarationRequest,
     * mais avant de remplir le reste, avec de quoi écrire à l'autre personne.
     * Limité en fréquence (routes/web.php) : on ne doit pas pouvoir énumérer les numéros.
     *
     * C'est aussi le contrôle de la première étape du formulaire (bouton « Suivant ») :
     * un numéro mal formé, ou une perte déjà en cours pour cet objet, y est signalé
     * avant de passer à la suite.
     *
     * Réponse : { conflict: null, error?: "..." } ou { conflict: { state, blocking, id, owner? } }
     * - error : numéro invalide, à corriger avant de continuer ;
     * - state "owned" : enregistré dans C'est à moi par un autre ; "lost" : déclaré perdu par un autre ;
     * - blocking : la déclaration sera refusée (jamais pour une autorité qui signale un vol) ;
     * - owner : nom du détenteur, pour une autorité uniquement.
     */
    public function checkNumber(Request $request, ObjectConsultation $consultation): JsonResponse
    {
        $user = $request->user();
        $type = DeclarationType::tryFrom((string) $request->query('type'));
        $category = Category::tryFrom((string) $request->query('category'));
        $identifier = trim((string) $request->query('identifier'));

        if (! $category || $identifier === '') {
            return response()->json(['conflict' => null]);
        }

        $documentType = IdDocumentType::tryFrom((string) $request->query('id_document_type'));
        $error = Identifier::error($category, $identifier, $documentType);
        if (! $error && $type === DeclarationType::Lost) {
            $ownLoss = $user->declarations()->activeLoss()
                ->where('category', $category)
                ->where('identifier', Identifier::normalize($category, $identifier))
                ->exists();
            $error = $ownLoss ? 'Vous avez déjà une déclaration de perte en cours pour cet objet.' : null;
        }
        if ($error) {
            return response()->json(['conflict' => null, 'error' => $error]);
        }

        if ($category === Category::IdDocument || ! in_array($type, [DeclarationType::Lost, DeclarationType::Mine], true)) {
            return response()->json(['conflict' => null]);
        }

        $lost = $type === DeclarationType::Mine ? Declaration::lossOfAnother($category, $identifier, $user) : null;
        $other = $lost ?? Declaration::recordOfAnother($category, $identifier, $user);
        if (! $other) {
            return response()->json(['conflict' => null]);
        }

        // Comme après une vérification : le déclarant en garde la trace (alerte s'il
        // recherche l'objet), et l'utilisateur peut lui écrire. Jamais pour une autorité.
        $consultation->afterVerification(
            $user,
            new VerificationResult($lost ? VerificationOutcome::Flagged : VerificationOutcome::OwnedByOther, $category, $other, $user),
            (string) $request->ip(),
        );

        return response()->json(['conflict' => array_filter([
            'state' => $lost ? 'lost' : 'owned',
            'blocking' => ! $user->isAuthority(),
            'id' => $other->id,
            'owner' => $user->isAuthority() ? $other->user->name : null,
        ], fn ($value) => $value !== null)]);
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
