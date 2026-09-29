<?php

namespace App\Notifications;

use App\Http\Controllers\Auth\PasswordResetLinkController;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Code à 6 chiffres pour réinitialiser son mot de passe, valable
 * PasswordResetLinkController::CODE_TTL_MINUTES minutes (section 11).
 */
class PasswordResetCode extends Notification
{
    public function __construct(public readonly string $code)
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
            ->subject('Votre code de réinitialisation GesKa')
            ->greeting('Bonjour,')
            ->line('Vous avez demandé à réinitialiser le mot de passe de votre compte GesKa.')
            ->line('Votre code : **'.$this->code.'**')
            ->line('Il est valable '.PasswordResetLinkController::CODE_TTL_MINUTES.' minutes.')
            ->action('Saisir le code', route('password.reset', ['email' => $notifiable->email]))
            ->line("Si vous n'êtes pas à l'origine de cette demande, ignorez ce message : votre mot de passe reste inchangé.")
            ->salutation("L'équipe GesKa");
    }
}
