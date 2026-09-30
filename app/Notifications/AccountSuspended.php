<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Au citoyen dont le compte est suspendu : par email uniquement (il ne peut
 * plus se connecter), avec le motif.
 */
class AccountSuspended extends Notification
{
    public function __construct(
        public readonly string $name,
        public readonly string $reason,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('GesKa — Votre compte est suspendu')
            ->greeting('Bonjour '.$this->name.',')
            ->line("L'équipe GesKa a suspendu votre compte. Vous ne pouvez plus vous connecter, et vos déclarations ne sont plus visibles.")
            ->line('Motif : '.$this->reason)
            ->line('Pour en discuter, répondez à cet email ou écrivez-nous depuis la page Contact du site.')
            ->salutation("L'équipe GesKa");
    }
}
