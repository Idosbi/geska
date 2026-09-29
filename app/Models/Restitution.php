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

    public function isCompleted(): bool
    {
        return $this->status === RestitutionStatus::Completed;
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
