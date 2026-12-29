<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Category;
use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Declaration;
use App\Notifications\DeclarationModerated;
use App\Support\BrowseFilters;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Toutes les déclarations (docs/regles-et-parcours.md, section 14) : l'admin
 * les consulte, les corrige, les exporte et les supprime (motif transmis au
 * déclarant). Une déclaration supprimée va à la corbeille : restaurable pendant
 * `geska.trash_days` jours, puis effacée pour de bon.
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
        [$filters, $query] = $this->filtered($request);

        return view('admin.declarations.index', [
            'filters' => $filters,
            'declarations' => $query->paginate(BrowseFilters::PER_PAGE_TABLE)->withQueryString(),
        ]);
    }

    /** Export CSV, avec les filtres de la liste */
    public function export(Request $request): StreamedResponse
    {
        [, $query] = $this->filtered($request);
        AdminAction::record('export.declarations', $query->count().' déclarations');

        return Csv::download('geska-declarations-'.now()->format('Y-m-d').'.csv',
            ['N°', 'Type', 'Catégorie', 'Objet', 'Numéro', 'Statut', 'Ville', 'Lieu', 'Date', 'Déclarant', 'Email', 'Téléphone', 'Officiel', 'Déclaré le'],
            $query->lazy()->map(fn (Declaration $d) => [
                $d->id, $d->type->label(), $d->categoryLabel(), $d->title, $d->identifier, $d->statusLabel(),
                $d->city, $d->location, $d->event_date?->format('d/m/Y'),
                $d->user->name, $d->user->email, $d->user->phone, $d->is_official ? 'oui' : 'non',
                $d->created_at->format('d/m/Y H:i'),
            ]));
    }

    public function show(Declaration $declaration): View
    {
        $declaration->load(['user', 'mineDeclaration', 'restitutionAsLost.foundDeclaration.user', 'restitutionAsFound.lostDeclaration.user']);

        return view('admin.declarations.show', [
            'declaration' => $declaration,
            'history' => $declaration->objectHistory()->load('actor'),
            // Fiche C'est à moi : cessions proposées ou faites, la plus ancienne d'abord (section 5 bis)
            'transfers' => $declaration->transfers()->oldest('id')->get(),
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
        // Ancienne photo effacée si plus aucune déclaration ne l'utilise (corbeille comprise)
        if ($request->hasFile('photo') && $previousPhoto && ! Declaration::withTrashed()->where('photo_path', $previousPhoto)->exists()) {
            Storage::disk('public')->delete($previousPhoto);
        }

        $declaration->recordEvent(DeclarationEventType::EditedByAdmin, $request->user(), ['fields' => $changed]);
        $declaration->user->notify(new DeclarationModerated('edited', $declaration->title, $declaration->id));
        AdminAction::record('declaration.edited', $this->subject($declaration), implode(', ', $changed));

        return redirect()->route('admin.declarations.show', $declaration)->with('status', 'Déclaration corrigée : le déclarant a été prévenu.');
    }

    /** Suppression motivée, vers la corbeille ; jamais pendant une restitution en cours */
    public function destroy(Request $request, Declaration $declaration): RedirectResponse
    {
        $data = $request->validateWithBag('delete', [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        if ($declaration->status === DeclarationStatus::InProgress) {
            return back()->withErrors(['status' => 'Une restitution est en cours : annulez-la ou clôturez-la avant de supprimer la déclaration.']);
        }

        $title = $declaration->title;
        $declaration->forceFill(['deletion_reason' => $data['reason']])->save();
        $declaration->delete(); // corbeille : la photo reste sur le disque tant qu'elle est restaurable
        $declaration->user->notify(new DeclarationModerated('deleted', $title, listKey: $this->listKey($declaration), reason: $data['reason']));
        AdminAction::record('declaration.deleted', $this->subject($declaration), $data['reason']);

        return redirect()->route('admin.declarations')->with('status', "Déclaration « {$title} » supprimée : le motif a été transmis au déclarant. Elle reste restaurable ".config('geska.trash_days').' jours dans la corbeille.');
    }

    /** Corbeille : déclarations supprimées par l'équipe, encore restaurables */
    public function trash(): View
    {
        return view('admin.trash', [
            'declarations' => Declaration::onlyTrashed()->with('user')->latest('deleted_at')->paginate(BrowseFilters::PER_PAGE_TABLE),
        ]);
    }

    public function restore(Declaration $declaration): RedirectResponse
    {
        abort_unless($declaration->trashed(), 404);

        $declaration->forceFill(['deletion_reason' => null])->restore();
        $declaration->user->notify(new DeclarationModerated('restored', $declaration->title, $declaration->id));
        AdminAction::record('declaration.restored', $this->subject($declaration));

        return back()->with('status', "Déclaration « {$declaration->title} » restaurée : le déclarant a été prévenu.");
    }

    /** Suppression définitive depuis la corbeille : photo effacée du disque (événement du modèle) */
    public function forceDestroy(Declaration $declaration): RedirectResponse
    {
        abort_unless($declaration->trashed(), 404);

        $subject = $this->subject($declaration);
        $declaration->forceDelete();
        AdminAction::record('declaration.purged', $subject);

        return back()->with('status', 'Déclaration supprimée définitivement.');
    }

    /**
     * @return array{0: array<string, string|null>, 1: Builder<Declaration>} filtres validés et déclarations correspondantes
     */
    private function filtered(Request $request): array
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

        return [$filters, $query];
    }

    /** « iPhone 14 » (n° 12) de Awa Traoré, pour le journal */
    private function subject(Declaration $declaration): string
    {
        return '« '.$declaration->title.' » (n° '.$declaration->id.') de '.$declaration->user->name;
    }

    /** Liste où le déclarant retrouvait sa déclaration (lien de la notification) */
    private function listKey(Declaration $declaration): string
    {
        return match ($declaration->type) {
            DeclarationType::Lost => 'lost',
            DeclarationType::Found => $declaration->status === DeclarationStatus::Returned ? 'returned' : 'found',
            DeclarationType::Mine => 'mine',
        };
    }
}
