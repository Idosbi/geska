<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Message "Contacter" relayé à un déclarant (avec declaration_id), ou
 * message à l'équipe GesKa (sans). L'expéditeur ne voit jamais l'email
 * du déclarant (docs/regles-et-parcours.md, section 9).
 */
class ContactMessage extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'sender_name',
        'sender_email',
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
