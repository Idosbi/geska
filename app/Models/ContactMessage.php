<?php

namespace App\Models;

use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Message "Contacter" relayé à un déclarant (avec declaration_id), ou
 * message à l'équipe GesKa (sans). L'expéditeur ne voit jamais l'email
 * du déclarant (docs/regles-et-parcours.md, section 9).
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
        ];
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

    /** @return BelongsTo<Declaration, $this> */
    public function declaration(): BelongsTo
    {
        return $this->belongsTo(Declaration::class);
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
