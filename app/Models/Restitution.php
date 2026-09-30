<?php

namespace App\Models;

use App\Enums\RestitutionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Restitution à double validation : terminée uniquement quand les deux
 * parties ont confirmé la remise en main propre (docs/regles-et-parcours.md, section 7).
 *
 * @property RestitutionStatus $status
 */
class Restitution extends Model
{
    /** Tout est déduit côté serveur : rien d'assignable en masse */
    protected $guarded = ['*'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RestitutionStatus::class,
            'lost_confirmed_at' => 'datetime',
            'found_confirmed_at' => 'datetime',
        ];
    }

    /**
     * En attente depuis au moins `geska.restitution_stale_days` jours : l'admin
     * peut l'annuler ou la clôturer (docs/regles-et-parcours.md, section 14).
     *
     * @param \Illuminate\Database\Eloquent\Builder<Restitution> $query
     */
    public function scopeStale(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where('status', RestitutionStatus::Pending)
            ->where('created_at', '<=', now()->subDays(config('geska.restitution_stale_days')));
    }

    /** Jours écoulés depuis le lancement */
    public function ageInDays(): int
    {
        return (int) $this->created_at->diffInDays(now());
    }

    public function isCompleted(): bool
    {
        return $this->status === RestitutionStatus::Completed;
    }

    /** L'autre déclaration de la restitution, vue depuis l'une des deux */
    public function otherSide(Declaration $declaration): Declaration
    {
        return $declaration->id === $this->lost_declaration_id ? $this->foundDeclaration : $this->lostDeclaration;
    }

    /** Ce côté a-t-il déjà confirmé la remise en main propre ? */
    public function confirmedBy(Declaration $declaration): bool
    {
        return (bool) ($declaration->id === $this->lost_declaration_id ? $this->lost_confirmed_at : $this->found_confirmed_at);
    }

    /**
     * Coordonnées de l'autre partie, montrées aux deux parties pendant la
     * restitution uniquement (docs/regles-et-parcours.md, section 9).
     *
     * @return array{name: string, phone: ?string, email: string, official: bool}
     */
    public function contactFor(Declaration $declaration): array
    {
        $other = $this->otherSide($declaration)->user;

        return [
            'name' => $other->name,
            'phone' => $other->phone,
            'email' => $other->email,
            'official' => $other->isAuthority(),
        ];
    }

    /** @return BelongsTo<Declaration, $this> */
    public function lostDeclaration(): BelongsTo
    {
        return $this->belongsTo(Declaration::class, 'lost_declaration_id');
    }

    /** @return BelongsTo<Declaration, $this> */
    public function foundDeclaration(): BelongsTo
    {
        return $this->belongsTo(Declaration::class, 'found_declaration_id');
    }

    /** @return BelongsTo<User, $this> */
    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }
}
