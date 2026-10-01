<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use App\Models\Restitution;
use App\Support\Space;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Au déclarant de l'objet trouvé : le propriétaire de la perte a reconnu son
 * objet et lancé la restitution (docs/regles-et-parcours.md, section 7).
 */
class RestitutionStarted extends Notification
{
    public function __construct(public readonly Restitution $restitution)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $notifiable->notify_channel === NotifyChannel::Email ? ['database', 'mail'] : ['database'];
    }

    /**
     * @return array{title: string, message: string, link: string, restitution_id: int}
     */
    public function toArray(object $notifiable): array
    {
        $lost = $this->restitution->lostDeclaration;

        return [
            'title' => "Une restitution a été lancée pour l'objet que vous avez trouvé",
            'message' => "Le propriétaire de « {$lost->title} » pense qu'il s'agit de l'objet que vous avez trouvé. Convenez d'un lieu de remise : une fois l'objet rendu, c'est lui qui confirmera l'avoir récupéré.",
            'link' => Space::route('declarations.show', $this->restitution->found_declaration_id, false, $notifiable),
            'restitution_id' => $this->restitution->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject('GesKa — '.$data['title'])
            ->line($data['message'])
            ->action('Voir la restitution', Space::route('declarations.show', $this->restitution->found_declaration_id, for: $notifiable))
            ->salutation("L'équipe GesKa");
    }
}
