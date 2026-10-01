<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Une ligne du journal de l'équipe (docs/regles-et-parcours.md, section 14) :
 * qui a fait quoi, sur qui, quand. Jamais modifiée ni supprimée depuis l'admin.
 */
class AdminAction extends Model
{
    public const UPDATED_AT = null;

    /** Libellé de chaque action, dans l'ordre du menu */
    public const LABELS = [
        'declaration.edited' => 'Déclaration corrigée',
        'declaration.deleted' => 'Déclaration mise à la corbeille',
        'declaration.restored' => 'Déclaration restaurée',
        'declaration.purged' => 'Déclaration supprimée définitivement',
        // Inscrit au nom de l'autorité : c'est son signalement qui retire la fiche
        'declaration.official_theft' => 'Fiche retirée après un signalement officiel de vol',
        'restitution.cancelled' => 'Restitution annulée',
        'restitution.closed' => 'Restitution clôturée',
        'deletion.approved' => 'Suppression de compte validée',
        'deletion.refused' => 'Suppression de compte refusée',
        'testimonial.hidden' => 'Avis masqué',
        'testimonial.published' => 'Avis republié',
        'report.handled' => 'Signalement traité',
        'report.message_deleted' => 'Message signalé supprimé',
        'user.suspended' => 'Compte suspendu',
        'user.reactivated' => 'Compte réactivé',
        'authority.created' => 'Compte autorité créé',
        'authority.updated' => 'Compte autorité modifié',
        'authority.password_reset' => 'Mot de passe autorité réinitialisé',
        'authority.deleted' => 'Compte autorité supprimé',
        'admin.created' => 'Administrateur créé',
        'admin.deleted' => 'Administrateur supprimé',
        'admin.two_factor_reset' => 'Double authentification retirée',
        'settings.updated' => 'Réglages modifiés',
        'export.declarations' => 'Export des déclarations',
        'export.users' => 'Export des utilisateurs',
    ];

    /** Tout est déduit côté serveur */
    protected $guarded = ['*'];

    /** Inscrit une action de l'admin connecté */
    public static function record(string $action, string $subject, ?string $details = null): self
    {
        $admin = auth()->user();

        $entry = new self;
        $entry->forceFill([
            'admin_id' => $admin?->id,
            'admin_email' => $admin?->email ?? 'système',
            'action' => $action,
            'subject' => mb_substr($subject, 0, 255),
            'details' => $details,
            'created_at' => now(),
        ])->save();

        return $entry;
    }

    public function label(): string
    {
        return self::LABELS[$this->action] ?? $this->action;
    }

    /** @return BelongsTo<User, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
