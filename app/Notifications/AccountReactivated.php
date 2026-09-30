<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use App\Support\Space;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Au citoyen : l'équipe GesKa a levé la suspension de son compte.
 */
class AccountReactivated extends Notification
{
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
            'title' => 'Votre compte est réactivé',
            'message' => 'Vous pouvez de nouveau vous connecter ; vos déclarations sont de nouveau visibles.',
            'link' => Space::route('home', [], false, $notifiable),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('GesKa — Votre compte est réactivé')
            ->line($this->toArray($notifiable)['message'])
            ->action('Me connecter', route('login'))
            ->salutation("L'équipe GesKa");
    }
}
