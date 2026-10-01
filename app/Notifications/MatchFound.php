<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use App\Models\Declaration;
use App\Support\Space;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "Votre objet a peut-être été retrouvé" : une déclaration "trouvé" correspond
 * à une perte en cours (docs/regles-et-parcours.md, sections 6 et 10).
 * Envoyée au propriétaire de la perte, quel que soit l'ordre des déclarations.
 *
 * Toujours dans la cloche ; par email si c'est le canal choisi. WhatsApp :
 * choix enregistré, envoi réel plus tard (cloche seulement en attendant).
 */
class MatchFound extends Notification
{
    public function __construct(
        public readonly Declaration $lost,
        public readonly Declaration $found,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable->notify_channel === NotifyChannel::Email ? ['database', 'mail'] : ['database'];
    }

    /**
     * @return array{title: string, message: string, link: string, lost_id: int, found_id: int}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Votre objet a peut-être été retrouvé',
            'message' => "Un objet correspondant à votre déclaration « {$this->lost->title} » a été déclaré trouvé.",
            'link' => Space::route('declarations.show', $this->lost, false, $notifiable),
            'lost_id' => $this->lost->id,
            'found_id' => $this->found->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('GesKa — votre objet a peut-être été retrouvé')
            ->greeting('Bonjour '.$notifiable->first_name.',')
            ->line("Un objet correspondant à votre déclaration « {$this->lost->title} » vient d'être déclaré trouvé sur GesKa.")
            ->action('Voir la correspondance', Space::route('declarations.show', $this->lost, for: $notifiable))
            ->line("Si c'est bien le vôtre, vous recevrez les coordonnées de la personne qui l'a trouvé ; la restitution sera terminée dès que vous aurez confirmé l'avoir récupéré.")
            ->salutation("L'équipe GesKa");
    }
}
