<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email de confirmation envoyé après la suppression du compte (le compte
 * n'existe plus : notification « à la demande », par email uniquement).
 */
class AccountDeleted extends Notification
{
    public function __construct(public readonly string $name)
    {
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
            ->subject('GesKa — Votre compte a été supprimé')
            ->greeting('Bonjour '.$this->name.',')
            ->line('Comme vous l\'avez demandé, votre compte GesKa et vos déclarations ont été supprimés.')
            ->line('Vous pouvez créer un nouveau compte à tout moment.')
            ->salutation("L'équipe GesKa");
    }
}
