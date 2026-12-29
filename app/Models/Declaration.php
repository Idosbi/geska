<?php

namespace App\Models;

use App\Enums\Category;
use App\Enums\DeclarationEventType;
use App\Enums\DeclarationStatus;
use App\Enums\DeclarationType;
use App\Enums\IdDocumentType;
use App\Support\Identifier;
use Database\Factories\DeclarationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Objet perdu, objet trouvé ou fiche "C'est à moi"
 * (docs/regles-et-parcours.md, sections 3 à 7).
 *
 * @property DeclarationType $type
 * @property Category $category
 * @property ?IdDocumentType $id_document_type
 * @property DeclarationStatus $status
 */
class Declaration extends Model
{
    /** @use HasFactory<DeclarationFactory> */
    use HasFactory;

    // Supprimée par l'équipe : à la corbeille (restaurable), puis effacée pour de bon
    // après `geska.trash_days` jours. Son auteur, lui, la supprime définitivement.
    use Prunable, SoftDeletes;

    /**
     * `user_id`, `status`, `is_official` et `mine_declaration_id` ne sont
     * jamais assignés en masse : ils sont déduits côté serveur.
     *
     * @var list<string>
     */
    protected $fillable = [
        'type',
        'category',
        'id_document_type',
        'title',
        'brand',
        'model',
        'identifier',
        'description',
        'photo_path',
        'city',
        'location',
        'event_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DeclarationType::class,
            'category' => Category::class,
            'id_document_type' => IdDocumentType::class,
            'status' => DeclarationStatus::class,
            'event_date' => 'date',
            'is_official' => 'boolean',
        ];
    }

    /**
     * L'identifiant est toujours stocké normalisé : la vérification et le
     * rapprochement comparent des numéros exacts (App\Support\Identifier).
     * Fait à l'enregistrement, quand la catégorie est forcément connue.
     */
    protected static function booted(): void
    {
        static::saving(function (Declaration $declaration) {
            if ($declaration->isDirty('identifier') || $declaration->isDirty('category')) {
                $raw = $declaration->identifier;
                $declaration->identifier = $raw === null || trim($raw) === ''
                    ? null
                    : Identifier::normalize($declaration->category, $raw);
            }
        });

        // Photo supprimée du disque à la suppression définitive, et seulement si plus
        // aucune déclaration ne l'utilise, corbeille comprise (une perte déclarée
        // depuis "C'est à moi" reprend la photo de la fiche)
        static::forceDeleted(function (Declaration $declaration) {
            // (ni gardée comme preuve d'un ancien propriétaire après une cession)
            if ($declaration->photo_path && ! static::withTrashed()->where('photo_path', $declaration->photo_path)->exists()
                && ! OwnershipTransfer::where('previous_photo_path', $declaration->photo_path)->exists()) {
                Storage::disk('public')->delete($declaration->photo_path);
            }
        });

        // Perte supprimée (par son auteur ou par l'équipe) ou restaurée : le statut de
        // sa fiche "C'est à moi" suit, sinon elle resterait bloquée sur "perdu"
        static::deleted(fn (Declaration $declaration) => $declaration->syncRecordStatus());
        static::restored(fn (Declaration $declaration) => $declaration->syncRecordStatus());
    }

    /**
     * Statut de la fiche "C'est à moi" de cette perte : "perdu" tant qu'il lui reste
     * une perte en cours, sinon "à moi" (docs/regles-et-parcours.md, section 5).
     */
    private function syncRecordStatus(): void
    {
        $record = $this->type === DeclarationType::Lost
            ? $this->mineDeclaration()->withTrashed()->first()
            : null;

        $record?->forceFill([
            'status' => $record->lossDeclarations()->activeLoss()->exists() ? DeclarationStatus::Lost : DeclarationStatus::Owned,
        ])->save();
    }

    /**
     * Déclarations à la corbeille depuis plus de `geska.trash_days` jours :
     * effacées pour de bon par `php artisan model:prune` (routes/console.php).
     *
     * @return Builder<Declaration>
     */
    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(config('geska.trash_days')));
    }

    /**
     * Ce numéro est-il déjà enregistré dans "C'est à moi" par un autre compte ?
     * Un objet n'a qu'un propriétaire : le second enregistrement est refusé.
     */
    public static function registeredByAnother(Category $category, string $identifier, User $user): bool
    {
        return static::recordOfAnother($category, $identifier, $user) !== null;
    }

    /** Fiche "C'est à moi" d'un autre compte pour ce numéro (la plus ancienne), ou null */
    public static function recordOfAnother(Category $category, string $identifier, User $user): ?self
    {
        return static::ofType(DeclarationType::Mine)
            ->where('category', $category)
            ->where('identifier', Identifier::normalize($category, $identifier))
            ->where('user_id', '!=', $user->id)
            ->oldest('id')
            ->first();
    }

    /**
     * Perte en cours déclarée par un autre compte pour ce numéro, ou null : on
     * n'enregistre pas comme sien un objet que quelqu'un recherche (section 8).
     */
    public static function lossOfAnother(Category $category, string $identifier, User $user): ?self
    {
        return static::query()->activeLoss()
            ->where('category', $category)
            ->where('identifier', Identifier::normalize($category, $identifier))
            ->where('user_id', '!=', $user->id)
            ->oldest('id')
            ->first();
    }

    /** Titre d'un téléphone / ordinateur : marque + modèle ("Apple iPhone 14 Pro") */
    public static function composeTitle(?string $brand, ?string $model): string
    {
        return trim(preg_replace('/\s+/', ' ', trim((string) $brand).' '.trim((string) $model)));
    }

    /** Libellé du badge de statut (dépend du type) */
    public function statusLabel(): string
    {
        return $this->status->label($this->type);
    }

    /** URL publique de la photo (disque "public"), ou null */
    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /** Libellé du numéro : "IMEI", "Adresse MAC", "N° CNIB"... */
    public function identifierLabel(): string
    {
        return $this->id_document_type
            ? 'N° '.$this->id_document_type->label()
            : $this->category->identifierLabel();
    }

    /**
     * Objet présenté dans la fenêtre de confirmation (nom + numéro en gras),
     * pour qu'on ne confonde pas deux objets au nom proche.
     *
     * @return array{name: string, idLabel: string, idValue: ?string}
     */
    public function confirmSubject(): array
    {
        return ['name' => $this->title, 'idLabel' => $this->identifierLabel(), 'idValue' => $this->identifier];
    }

    /**
     * Ajoute une ligne à l'historique de l'objet.
     *
     * @param array<string, mixed>|null $data
     */
    public function recordEvent(DeclarationEventType $type, ?User $actor = null, ?array $data = null): DeclarationEvent
    {
        $event = new DeclarationEvent;
        $event->forceFill([
            'declaration_id' => $this->id,
            'type' => $type,
            'actor_id' => $actor?->id,
            'data' => $data,
            'created_at' => now(),
        ])->save();

        return $event;
    }

    /** Lieu et date de la perte ou de la découverte, pour l'historique */
    public function placeData(): array
    {
        return array_filter([
            'city' => $this->city,
            'location' => $this->location,
            'event_date' => $this->event_date?->toDateString(),
        ]);
    }

    /**
     * Historique de l'OBJET, pas seulement de cette déclaration : une fiche
     * C'est à moi et toutes ses pertes forment un seul objet, dont l'historique
     * est le même quelle que soit la liste d'où on l'ouvre.
     *
     * @return Collection<int, DeclarationEvent>
     */
    public function objectHistory(): Collection
    {
        $record = $this->type === DeclarationType::Mine ? $this : $this->mineDeclaration;
        $ids = $record
            ? $record->lossDeclarations()->pluck('id')->push($record->id)
            : collect([$this->id]);

        return DeclarationEvent::with('declaration')
            ->whereIn('declaration_id', $ids)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /** Restitution en cours ou terminée de cette déclaration (côté perte ou côté objet trouvé) */
    public function restitution(): ?Restitution
    {
        return match ($this->type) {
            DeclarationType::Lost => $this->restitutionAsLost,
            DeclarationType::Found => $this->restitutionAsFound,
            default => null,
        };
    }

    /** Catégorie affichée : "Pièce d'identité — CNIB" pour une pièce */
    public function categoryLabel(): string
    {
        return $this->id_document_type
            ? $this->category->label().' — '.$this->id_document_type->label()
            : $this->category->label();
    }

    // ----- Relations -----

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Perte déclarée depuis cette fiche "C'est à moi" @return BelongsTo<Declaration, $this> */
    public function mineDeclaration(): BelongsTo
    {
        return $this->belongsTo(self::class, 'mine_declaration_id');
    }

    /** Cessions de cette fiche "C'est à moi", proposées ou faites @return HasMany<OwnershipTransfer, $this> */
    public function transfers(): HasMany
    {
        return $this->hasMany(OwnershipTransfer::class);
    }

    /** Cession proposée par son propriétaire, en attente de réponse */
    public function openTransfer(): ?OwnershipTransfer
    {
        return $this->transfers()->open()->latest('id')->first();
    }

    /** Pertes déclarées depuis cette fiche "C'est à moi" @return HasMany<Declaration, $this> */
    public function lossDeclarations(): HasMany
    {
        return $this->hasMany(self::class, 'mine_declaration_id');
    }

    /** Restitution active ou terminée, côté perte ou côté objet trouvé @return HasOne<Restitution, $this> */
    public function restitutionAsLost(): HasOne
    {
        return $this->hasOne(Restitution::class, 'lost_declaration_id')->latestOfMany();
    }

    /** @return HasOne<Restitution, $this> */
    public function restitutionAsFound(): HasOne
    {
        return $this->hasOne(Restitution::class, 'found_declaration_id')->latestOfMany();
    }

    /** Objets trouvés écartés par le propriétaire de cette perte ("Ce n'est pas mon objet") @return BelongsToMany<Declaration, $this> */
    public function dismissedMatches(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'dismissed_matches', 'lost_declaration_id', 'found_declaration_id')->withTimestamps();
    }

    /** @return HasMany<ContactMessage, $this> */
    public function contactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class);
    }

    // ----- Portées -----

    /** @param Builder<Declaration> $query */
    public function scopeOfType(Builder $query, DeclarationType $type): void
    {
        $query->where('type', $type);
    }


    /**
     * Pertes en cours (recherchées ou en restitution) : les seules affichées
     * dans "Objets perdus" et comptées dans son compteur (section 5).
     *
     * @param Builder<Declaration> $query
     */
    public function scopeActiveLoss(Builder $query): void
    {
        $query->where('type', DeclarationType::Lost)
            ->whereIn('status', [DeclarationStatus::Searching, DeclarationStatus::InProgress]);
    }
}
