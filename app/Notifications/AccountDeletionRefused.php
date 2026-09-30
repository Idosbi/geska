<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Au citoyen : l'admin a refusé sa demande de suppression de compte, avec le
 * motif (docs/regles-et-parcours.md, sections 11 et 14).
 */
class AccountDeletionRefused extends Notification
{
    public function __construct(public readonly string $reason)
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
     * @return array{title: string, message: string, link: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Demande de suppression refusée',
            'message' => 'Motif : '.$this->reason,
            'link' => route('citizen.account-deletion', absolute: false),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('GesKa — Demande de suppression de compte refusée')
            ->line("L'équipe GesKa n'a pas pu valider la suppression de votre compte.")
            ->line('Motif : '.$this->reason)
            ->action('Voir ma demande', route('citizen.account-deletion'))
            ->salutation("L'équipe GesKa");
    }
}
