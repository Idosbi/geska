<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Category;
use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Http\Controllers\Controller;
use App\Models\Declaration;
use App\Notifications\DeclarationModerated;
use App\Support\BrowseFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Toutes les déclarations (docs/regles-et-parcours.md, section 14) : l'admin
 * les consulte, les corrige et les supprime (motif transmis au déclarant).
 * Le numéro et le type restent figés : anti-fraude, et rapprochements intacts.
 */
class DeclarationController extends Controller
{
    /** Libellés des champs modifiables, pour l'historique */
    private const FIELD_LABELS = [
        'brand' => 'marque', 'model' => 'modèle', 'description' => 'description',
        'city' => 'ville', 'location' => 'lieu', 'event_date' => 'date', 'photo_path' => 'photo',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            ...BrowseFilters::rules(),
            'type' => ['nullable', Rule::enum(DeclarationType::class)],
            'status' => ['nullable', Rule::enum(DeclarationStatus::class)],
            'declarant' => ['nullable', 'string', 'max:100'],
        ]);

        $query = BrowseFilters::apply(Declaration::query()->with(['user', 'restitutionAsLost', 'restitutionAsFound']), $filters, searchIdentifiers: true)
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['declarant'] ?? null, function (Builder $q, string $search) {
                $like = '%'.addcslashes(trim($search), '%_\\').'%';
                $q->whereHas('user', fn (Builder $u) => $u->where('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('authority_name', 'like', $like)
                    ->orWhereRaw("CONCAT_WS(' ', first_name, last_name) LIKE ?", [$like]));
            });

        return view('admin.declarations.index', [
            'filters' => $filters,
            'declarations' => $query->paginate(BrowseFilters::PER_PAGE_TABLE)->withQueryString(),
        ]);
    }

    public function show(Declaration $declaration): View
    {
        $declaration->load(['user', 'mineDeclaration', 'restitutionAsLost.foundDeclaration.user', 'restitutionAsFound.lostDeclaration.user']);

        return view('admin.declarations.show', [
            'declaration' => $declaration,
            'history' => $declaration->objectHistory()->load('actor'),
            'activeLoss' => $declaration->type === DeclarationType::Mine
                ? $declaration->lossDeclarations()->latest('id')->first()
                : null,
        ]);
    }

    public function edit(Declaration $declaration): View
    {
        return view('admin.declarations.edit', ['declaration' => $declaration]);
    }

    /** Correction par l'équipe : inscrite dans l'historique, le déclarant est prévenu */
    public function update(Request $request, Declaration $declaration): RedirectResponse
    {
        $isIdDocument = $declaration->category === Category::IdDocument;
        $isMine = $declaration->type === DeclarationType::Mine;

        $data = $request->validate([
            'brand' => $isIdDocument ? ['prohibited'] : ['required', 'string', 'max:60'],
            'model' => $isIdDocument ? ['prohibited'] : [$declaration->type === DeclarationType::Found ? 'nullable' : 'required', 'string', 'max:100'],
            'description' => $isIdDocument ? ['prohibited'] : ['nullable', 'string', 'max:2000'],
            'photo' => $isIdDocument ? ['prohibited'] : ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('geska.photo_max_kb')],
            'event_date' => $isMine ? ['prohibited'] : ['required', 'date', 'before_or_equal:today'],
            'city' => $isMine ? ['prohibited'] : ['required', Rule::in(config('geska.cities'))],
            'location' => $isMine ? ['prohibited'] : ['required', 'string', 'max:190'],
            // Le numéro et le type ne se corrigent jamais
            'identifier' => ['prohibited'],
            'type' => ['prohibited'],
        ]);

        $previousPhoto = $declaration->photo_path;
        $declaration->fill(collect($data)->except('photo')->all());
        if (! $isIdDocument) {
            $declaration->title = Declaration::composeTitle($declaration->brand, $declaration->model);
        }
        if ($request->hasFile('photo')) {
            $declaration->photo_path = $request->file('photo')->store('declarations', 'public');
        }

        $changed = array_values(array_intersect_key(self::FIELD_LABELS, $declaration->getDirty()));
        if (! $changed) {
            return redirect()->route('admin.declarations.show', $declaration)->with('status', 'Aucune modification.');
        }

        $declaration->save();
        // Ancienne photo effacée si plus aucune déclaration ne l'utilise
        if ($request->hasFile('photo') && $previousPhoto && ! Declaration::where('photo_path', $previousPhoto)->exists()) {
            Storage::disk('public')->delete($previousPhoto);
        }

        $declaration->recordEvent(DeclarationEventType::EditedByAdmin, $request->user(), ['fields' => $changed]);
        $declaration->user->notify(new DeclarationModerated('edited', $declaration->title, $declaration->id));

        return redirect()->route('admin.declarations.show', $declaration)->with('status', 'Déclaration corrigée : le déclarant a été prévenu.');
    }

    /** Suppression motivée ; jamais pendant une restitution en cours */
    public function destroy(Request $request, Declaration $declaration): RedirectResponse
    {
        $data = $request->validateWithBag('delete', [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        if ($declaration->status === DeclarationStatus::InProgress) {
            return back()->withErrors(['status' => 'Une restitution est en cours : annulez-la ou clôturez-la avant de supprimer la déclaration.']);
        }

        $declarant = $declaration->user;
        $listKey = match ($declaration->type) {
            DeclarationType::Lost => 'lost',
            DeclarationType::Found => $declaration->status === DeclarationStatus::Returned ? 'returned' : 'found',
            DeclarationType::Mine => 'mine',
        };
        $title = $declaration->title;

        $declaration->delete(); // photo effacée du disque si plus utilisée (événement du modèle)
        $declarant->notify(new DeclarationModerated('deleted', $title, listKey: $listKey, reason: $data['reason']));

        return redirect()->route('admin.declarations')->with('status', "Déclaration « {$title} » supprimée : le motif a été transmis au déclarant.");
    }
}
