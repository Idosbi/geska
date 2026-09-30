<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aux deux parties : la remise en main propre a été confirmée des deux côtés
 * (docs/regles-et-parcours.md, sections 7 et 10). Le lien dépend du
 * destinataire (C'est à moi si sa fiche est réactivée, sinon sa liste).
 */
class RestitutionCompleted extends Notification
{
    public function __construct(
        public readonly string $objectTitle,
        public readonly string $link,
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
     * @return array{title: string, message: string, link: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Restitution confirmée',
            'message' => "La restitution de « {$this->objectTitle} » a été confirmée par les deux parties.",
            'link' => $this->link,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('GesKa — restitution confirmée')
            ->line("La restitution de « {$this->objectTitle} » a été confirmée par les deux parties. Merci d'avoir utilisé GesKa !")
            ->salutation("L'équipe GesKa");
    }
}
