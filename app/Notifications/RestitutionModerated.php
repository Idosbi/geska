<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aux deux parties : l'équipe GesKa a annulé ou clôturé une restitution
 * restée sans confirmation (docs/regles-et-parcours.md, section 14), avec le motif.
 */
class RestitutionModerated extends Notification
{
    /** @param string $action "cancelled" ou "closed" */
    public function __construct(
        public readonly string $action,
        public readonly string $objectTitle,
        public readonly string $link,
        public readonly string $reason,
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
        $cancelled = $this->action === 'cancelled';

        return [
            'title' => $cancelled ? 'Restitution annulée par l\'équipe GesKa' : 'Restitution clôturée par l\'équipe GesKa',
            'message' => ($cancelled
                ? 'La restitution de « '.$this->objectTitle.' » a été annulée : l\'objet est de nouveau disponible pour une correspondance.'
                : 'La restitution de « '.$this->objectTitle.' » a été clôturée.')
                .' Motif : '.$this->reason,
            'link' => $this->link,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject('GesKa — '.$data['title'])
            ->line($data['message'])
            ->action('Voir l\'objet', url($this->link))
            ->line('Une question ? Écrivez-nous depuis « Aide et support ».')
            ->salutation("L'équipe GesKa");
    }
}
