<?php

namespace App\Models;

use App\Enums\DeclarationEventType;
use App\Enums\DeclarationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Une ligne de l'historique d'un objet. Le texte affiché dépend du type de
 * déclaration et de qui regarde ("vous" / "l'autre partie").
 *
 * @property DeclarationEventType $type
 * @property array<string, mixed>|null $data
 */
class DeclarationEvent extends Model
{
    public const UPDATED_AT = null;

    /** Tout est déduit côté serveur */
    protected $guarded = ['*'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => DeclarationEventType::class,
            'data' => 'array',
        ];
    }

    /** Auteur de l'événement (null : système) @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @return BelongsTo<Declaration, $this> */
    public function declaration(): BelongsTo
    {
        return $this->belongsTo(Declaration::class);
    }

    /** Texte de la ligne d'historique, vu par $viewer */
    public function label(?User $viewer = null): string
    {
        $place = $this->placeText();
        $isViewer = $viewer && $this->actor_id === $viewer->id;

        return match ($this->type) {
            DeclarationEventType::Declared => match ($this->declaration->type) {
                DeclarationType::Lost => 'Déclaré perdu'.$place,
                DeclarationType::Found => 'Déclaré trouvé'.$place,
                DeclarationType::Mine => "Enregistré dans C'est à moi",
            },
            DeclarationEventType::MarkedFound => 'Déclaré retrouvé',
            DeclarationEventType::LostAgain => 'Remis à perdu'.$place,
            DeclarationEventType::RegisteredAsMine => "Enregistré dans C'est à moi après avoir été retrouvé",
            DeclarationEventType::MatchFound => 'Correspondance trouvée'.(isset($this->data['with']) ? ' : « '.$this->data['with'].' »' : ''),
            DeclarationEventType::RestitutionStarted => 'Restitution lancée',
            DeclarationEventType::RestitutionConfirmed => match (true) {
                $isViewer => 'Vous avez confirmé avoir récupéré votre objet',
                // L'admin voit qui a confirmé
                (bool) $viewer?->isAdmin() => 'Remise confirmée par '.($this->actor?->name ?? 'le propriétaire'),
                default => 'Le propriétaire a confirmé avoir récupéré son objet',
            },
            // Cession : l'équipe voit les noms ; les deux propriétaires, chacun leur côté ; les autres, jamais un nom
            DeclarationEventType::OwnershipTransferred => match (true) {
                (bool) $viewer?->isAdmin() || (bool) $viewer?->isAuthority() => 'Cédé par '.($this->data['from_name'] ?? '?').' à '.($this->data['to_name'] ?? '?'),
                $viewer && $viewer->id === ($this->data['to_user_id'] ?? null) => "Vous l'avez reçu en cession d'un précédent propriétaire",
                $viewer && $viewer->id === ($this->data['from_user_id'] ?? null) => "Vous l'avez cédé à un nouveau propriétaire",
                default => 'Cédé à un nouveau propriétaire',
            },
            DeclarationEventType::EditedByAdmin => "Modifié par l'équipe GesKa".(empty($this->data['fields']) ? '' : ' ('.implode(', ', $this->data['fields']).')'),
            DeclarationEventType::RestitutionCancelled => "Restitution annulée par l'équipe GesKa".$this->reasonText(),
            DeclarationEventType::RestitutionClosedByAdmin => "Restitution clôturée par l'équipe GesKa".$this->reasonText(),
            DeclarationEventType::RestitutionCompleted => 'Restitution terminée'.$this->counterpartText($viewer),
            DeclarationEventType::Verified => 'Numéro vérifié par '
                .(empty($this->data['anonymous']) ? 'un utilisateur de GesKa' : 'un visiteur non connecté')
                .(empty($this->data['city']) ? '' : ' — depuis '.$this->data['city']),
        };
    }

    /**
     * " — objet rendu par Awa Traoré" sur l'historique d'une perte, " — objet rendu à
     * Awa Traoré" sur celui de l'objet trouvé. Le nom est inscrit à la fin de la
     * restitution ; pour les événements plus anciens, il est relu sur la restitution.
     * Jamais pour qui n'était pas partie à cette déclaration : après une cession, le
     * nouveau propriétaire voit l'historique de l'objet sans les noms (section 5 bis).
     */
    private function counterpartText(?User $viewer = null): string
    {
        $declaration = $this->declaration;
        if ($viewer && ! $viewer->isAdmin() && $declaration->user_id !== $viewer->id) {
            return '';
        }
        $name = $this->data['with']
            ?? $declaration->restitution()?->otherSide($declaration)?->user?->name;
        if (! $name) {
            return '';
        }

        return ($declaration->type === DeclarationType::Lost ? ' — objet rendu par ' : ' — objet rendu à ').$name;
    }

    /** " — motif : ..." pour une intervention de l'équipe */
    private function reasonText(): string
    {
        return empty($this->data['reason']) ? '' : ' — motif : '.$this->data['reason'];
    }

    /** " — Grand Marché, Ouagadougou (le 12 septembre 2026)" pour une perte ou une découverte */
    private function placeText(): string
    {
        $where = collect([$this->data['location'] ?? null, $this->data['city'] ?? null])->filter()->join(', ');
        $when = isset($this->data['event_date']) ? Carbon::parse($this->data['event_date'])->isoFormat('D MMMM YYYY') : null;

        return ($where ? ' — '.$where : '').($when ? ' (le '.$when.')' : '');
    }
}
