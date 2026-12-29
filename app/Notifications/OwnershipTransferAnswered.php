<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use App\Enums\TransferStatus;
use App\Models\OwnershipTransfer;
use App\Support\Space;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * À l'ancien propriétaire : le nouveau détenteur a accepté ou refusé la cession
 * (docs/regles-et-parcours.md, section 5 bis).
 */
class OwnershipTransferAnswered extends Notification
{
    public function __construct(public readonly OwnershipTransfer $transfer)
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
     * @return array{title: string, message: string, link: string, transfer_id: int}
     */
    public function toArray(object $notifiable): array
    {
        $title = $this->transfer->declaration->title;
        $accepted = $this->transfer->status === TransferStatus::Accepted;

        return [
            'title' => $accepted ? 'Cession acceptée' : 'Cession refusée',
            'message' => $accepted
                ? "La cession de « {$title} » a été acceptée : l'objet n'est plus dans votre C'est à moi. Vous le retrouvez dans « Objets cédés »."
                : "La cession de « {$title} » a été refusée : l'objet reste dans votre C'est à moi.",
            // Acceptée : la fiche n'est plus à lui, le lien mène à C'est à moi (bloc « Objets cédés »)
            'link' => $accepted
                ? Space::route('mine', [], false, $notifiable)
                : Space::route('declarations.show', $this->transfer->declaration_id, false, $notifiable),
            'transfer_id' => $this->transfer->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject('GesKa — '.$data['title'])
            ->line($data['message'])
            ->action('Voir C\'est à moi', Space::route('mine', for: $notifiable))
            ->salutation("L'équipe GesKa");
    }
}
