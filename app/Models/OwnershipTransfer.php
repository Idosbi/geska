<?php

namespace App\Models;

use App\Enums\TransferStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Cession d'une fiche C'est à moi à un autre compte citoyen (docs/regles-et-parcours.md,
 * section 5 bis). Proposée par le propriétaire, acceptée ou refusée par le nouveau
 * détenteur ; sans réponse sous `geska.transfer_days` jours, elle expire.
 *
 * @property TransferStatus $status
 */
class OwnershipTransfer extends Model
{
    /** Tout est déduit côté serveur : rien d'assignable en masse */
    protected $guarded = ['*'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TransferStatus::class,
            'responded_at' => 'datetime',
        ];
    }

    /** En attente et pas encore expirée @param Builder<OwnershipTransfer> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', TransferStatus::Pending)
            ->where('created_at', '>', now()->subDays(config('geska.transfer_days')));
    }

    /** En attente d'une réponse, et encore dans le délai */
    public function isOpen(): bool
    {
        return $this->status === TransferStatus::Pending && ! $this->isExpired();
    }

    /** En attente, mais sans réponse depuis trop longtemps */
    public function isExpired(): bool
    {
        return $this->status === TransferStatus::Pending
            && $this->created_at->lte(now()->subDays(config('geska.transfer_days')));
    }

    /** Date à laquelle une cession sans réponse expire */
    public function expiresAt(): Carbon
    {
        return $this->created_at->copy()->addDays(config('geska.transfer_days'));
    }

    /**
     * « Awa O. » : assez pour que le propriétaire reconnaisse son acquéreur, sans
     * dévoiler le nom complet de quiconque a un compte (section 5 bis).
     */
    public function recipientShortName(): string
    {
        $user = $this->toUser;

        return $user
            ? trim($user->first_name.' '.mb_substr((string) $user->last_name, 0, 1).($user->last_name ? '.' : ''))
            : $this->to_name;
    }

    /** @return BelongsTo<Declaration, $this> */
    public function declaration(): BelongsTo
    {
        // Corbeille comprise : la chaîne des propriétaires reste lisible par l'équipe
        return $this->belongsTo(Declaration::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function fromUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function toUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }
}
