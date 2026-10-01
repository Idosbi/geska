<?php

namespace App\Models;

use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Message "Contacter" relayé à un déclarant (avec declaration_id), ou
 * message à l'équipe GesKa (sans). Un message « Contacter » ouvre un fil de
 * conversation : les réponses s'y rattachent par `parent_id` et s'échangent
 * sur GesKa, sans qu'aucun des deux ne voie l'email de l'autre
 * (docs/regles-et-parcours.md, section 9). `read_at` : lu par son destinataire.
 */
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'sender_name',
        'sender_email',
        'subject',
        'message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'reported_at' => 'datetime',
            'report_handled_at' => 'datetime',
        ];
    }

    /**
     * Messages « Contacter » signalés comme abusifs par leur destinataire et pas
     * encore traités par l'équipe (docs/regles-et-parcours.md, section 14).
     *
     * @param Builder<ContactMessage> $query
     */
    public function scopePendingReport(Builder $query): void
    {
        $query->whereNotNull('reported_at')->whereNull('report_handled_at');
    }

    /**
     * Messages reçus par un utilisateur : ceux envoyés au sujet de ses déclarations.
     *
     * @param Builder<ContactMessage> $query
     */
    public function scopeReceivedBy(Builder $query, User $user): void
    {
        $query->whereHas('declaration', fn (Builder $q) => $q->where('user_id', $user->id));
    }

    /**
     * Messages à l'équipe GesKa (page Contact, Aide et support) : sans déclaration.
     *
     * @param Builder<ContactMessage> $query
     */
    public function scopeForTeam(Builder $query): void
    {
        $query->whereNull('declaration_id');
    }

    /** @param Builder<ContactMessage> $query */
    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    /**
     * Fils de conversation auxquels un utilisateur participe : ceux ouverts au
     * sujet de ses déclarations, et ceux qu'il a lui-même ouverts.
     *
     * @param Builder<ContactMessage> $query
     */
    public function scopeThreadsOf(Builder $query, User $user): void
    {
        $query->whereNull('parent_id')
            ->whereHas('declaration') // pas celles d'une déclaration à la corbeille
            ->where(fn (Builder $q) => $q
                ->whereHas('declaration', fn (Builder $d) => $d->where('user_id', $user->id))
                ->orWhere('sender_id', $user->id));
    }

    /**
     * Messages du fil, du plus ancien au plus récent (à appeler sur le premier).
     *
     * @return Collection<int, ContactMessage>
     */
    public function thread(): Collection
    {
        return collect([$this])->concat($this->replies);
    }

    /** Écrit par le déclarant de l'objet (et non par la personne qui l'a contacté) */
    public function isFromDeclarant(ContactMessage $root): bool
    {
        return $this->sender_id !== null && $this->sender_id === $root->declaration?->user_id;
    }

    /** L'utilisateur prend-il part à ce fil (déclarant, ou personne qui l'a ouvert) ? */
    public function involves(User $user): bool
    {
        return $this->declaration?->user_id === $user->id || $this->sender_id === $user->id;
    }

    /**
     * Ce message s'adresse-t-il à cet utilisateur ? Un message du déclarant
     * s'adresse à la personne qui a ouvert le fil, et inversement.
     */
    public function isAddressedTo(User $user, ContactMessage $root): bool
    {
        return $this->isFromDeclarant($root)
            ? $root->sender_id === $user->id
            : $root->declaration?->user_id === $user->id;
    }

    /** @return BelongsTo<Declaration, $this> */
    public function declaration(): BelongsTo
    {
        return $this->belongsTo(Declaration::class);
    }

    /** Premier message du fil (null : ce message est le premier) @return BelongsTo<ContactMessage, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** Réponses du fil, de la plus ancienne à la plus récente @return HasMany<ContactMessage, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->oldest()->oldest('id');
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
