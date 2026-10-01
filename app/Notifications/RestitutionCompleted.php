<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aux deux parties : le propriétaire a confirmé avoir récupéré son objet, la
 * restitution est terminée (docs/regles-et-parcours.md, sections 7 et 10). Le
 * lien dépend du destinataire (C'est à moi si sa fiche est réactivée, sinon sa liste).
 */
class RestitutionCompleted extends Notification
{
    /**
     * @param bool $byOwner destinataire = la personne qui avait trouvé l'objet :
     *                      elle apprend que le propriétaire a confirmé
     * @param string|null $ownerMessage mot laissé par le propriétaire en confirmant (facultatif)
     */
    public function __construct(
        public readonly string $objectTitle,
        public readonly string $link,
        public readonly bool $byOwner = false,
        public readonly ?string $ownerMessage = null,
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
            'title' => 'Restitution terminée',
            'message' => $this->byOwner
                ? "Le propriétaire de « {$this->objectTitle} » a confirmé avoir récupéré son objet. Merci de l'avoir rendu !"
                    .($this->ownerMessage ? ' Il vous a laissé un message.' : '')
                : "Vous avez confirmé avoir récupéré « {$this->objectTitle} » : la restitution est terminée.",
            'link' => $this->link,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('GesKa — restitution terminée')
            ->line($this->toArray($notifiable)['message']);

        if ($this->ownerMessage) {
            $mail->line('« '.$this->ownerMessage.' »');
        }

        return $mail->line("Merci d'avoir utilisé GesKa !")->salutation("L'équipe GesKa");
    }
}
