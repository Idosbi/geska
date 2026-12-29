<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use App\Models\Declaration;
use App\Support\Space;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Au détenteur d'une fiche "C'est à moi" : quelqu'un a déclaré trouvé un objet
 * portant le même numéro, alors qu'il ne l'a pas déclaré perdu (docs/regles-et-parcours.md,
 * sections 8 et 10). Il ne sait peut-être pas encore qu'il l'a perdu. S'il le
 * déclare perdu depuis sa fiche, le rapprochement avec l'objet trouvé se fait aussitôt.
 */
class RegisteredObjectFound extends Notification
{
    public function __construct(
        public readonly Declaration $record,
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
     * @return array{title: string, message: string, link: string, declaration_id: int, urgent: bool}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Alerte : un objet que vous avez enregistré a été déclaré trouvé',
            'message' => $this->message(),
            'link' => Space::route('declarations.show', $this->record, false, $notifiable),
            'declaration_id' => $this->record->id,
            'urgent' => true,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('GesKa — '.$this->toArray($notifiable)['title'])
            ->line($this->message())
            ->action('Voir mon objet', Space::route('declarations.show', $this->record, for: $notifiable))
            ->salutation("L'équipe GesKa");
    }

    private function message(): string
    {
        $found = $this->found;

        return "Le numéro de « {$this->record->title} », enregistré dans C'est à moi, a été déclaré trouvé"
            // Seul le nom d'un service officiel est donné, jamais celui d'un citoyen
            .($found->is_official ? ' par '.$found->user->name : '')
            .($found->city ? ' à '.$found->city : '')
            .($found->event_date ? ', le '.$found->event_date->isoFormat('D MMMM YYYY') : '')
            .". Si vous ne l'avez plus, ouvrez sa fiche et choisissez « Je l'ai perdu » : vous pourrez organiser sa restitution. Si vous l'avez toujours en main, signalez-le à l'équipe GesKa.";
    }
}
