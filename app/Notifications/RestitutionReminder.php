<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use App\Models\Restitution;
use App\Support\Space;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Au propriétaire d'une perte : rappel de confirmer qu'il a récupéré son objet
 * (docs/regles-et-parcours.md, section 7). Lui seul confirme ; tant qu'il ne le
 * fait pas, la personne qui a rendu l'objet reste « en cours ».
 * Envoyé par la commande geska:remind-restitutions.
 */
class RestitutionReminder extends Notification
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
            'title' => 'Avez-vous récupéré « '.$lost->title.' » ?',
            'message' => "Vous avez lancé la restitution de cet objet il y a {$this->restitution->ageInDays()} jours. Si la personne qui l'a trouvé vous l'a rendu, confirmez-le en un clic : elle attend votre confirmation.",
            'link' => Space::route('declarations.show', $lost, false, $notifiable),
            'restitution_id' => $this->restitution->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject('GesKa — '.$data['title'])
            ->line($data['message'])
            ->action("J'ai récupéré mon objet", Space::route('declarations.show', $this->restitution->lostDeclaration, for: $notifiable))
            ->line("Si vous ne l'avez pas encore récupéré, il n'y a rien à faire pour l'instant.")
            ->salutation("L'équipe GesKa");
    }
}
