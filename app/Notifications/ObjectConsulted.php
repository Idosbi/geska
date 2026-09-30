<?php

namespace App\Notifications;

use App\Enums\DeclarationType;
use App\Enums\NotifyChannel;
use App\Models\Declaration;
use App\Support\Space;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * Au déclarant : quelqu'un a vérifié le numéro de son objet (docs/regles-et-parcours.md,
 * sections 8 et 10). Jamais l'identité du consultant — seulement s'il était connecté
 * ou non ; au plus une fois par 24 h pour un même consultant.
 */
class ObjectConsulted extends Notification
{
    public function __construct(
        public readonly Declaration $declaration,
        public readonly Carbon $consultedAt,
        public readonly bool $anonymous = false,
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
     * @return array{title: string, message: string, link: string, declaration_id: int}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->declaration->type === DeclarationType::Found ? 'Un objet que vous avez déclaré a été vérifié' : 'Votre objet a été vérifié',
            'message' => $this->message(),
            'link' => Space::route('declarations.show', $this->declaration, false, $notifiable),
            'declaration_id' => $this->declaration->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('GesKa — '.$this->toArray($notifiable)['title'])
            ->line($this->message())
            ->line("Si quelqu'un détient cet objet, il peut vous écrire depuis GesKa.")
            ->action('Voir l\'objet', Space::route('declarations.show', $this->declaration, for: $notifiable))
            ->salutation("L'équipe GesKa");
    }

    private function message(): string
    {
        return 'Le numéro de « '.$this->declaration->title.' » a été vérifié par '
            .($this->anonymous ? 'un visiteur non connecté' : 'un utilisateur de GesKa')
            .', le '.$this->consultedAt->isoFormat('D MMMM YYYY [à] HH[h]mm').'.';
    }
}
