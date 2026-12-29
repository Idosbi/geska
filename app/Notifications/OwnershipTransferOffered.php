<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use App\Models\OwnershipTransfer;
use App\Support\Space;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Au nouveau détenteur : un propriétaire lui cède un objet enregistré dans C'est à moi
 * (docs/regles-et-parcours.md, section 5 bis). Il vérifie le numéro sur l'appareil,
 * puis accepte ou refuse.
 */
class OwnershipTransferOffered extends Notification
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
        $record = $this->transfer->declaration;

        return [
            'title' => 'Un objet vous est cédé',
            'message' => "{$this->transfer->from_name} vous cède « {$record->title} », enregistré dans C'est à moi. "
                ."Vérifiez que le numéro correspond bien à l'appareil que vous avez reçu, puis acceptez la cession avant le "
                .$this->transfer->expiresAt()->isoFormat('D MMMM YYYY').'.',
            'link' => Space::route('transfers.show', $this->transfer, false, $notifiable),
            'transfer_id' => $this->transfer->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject('GesKa — '.$data['title'])
            ->line($data['message'])
            ->action('Voir la cession', Space::route('transfers.show', $this->transfer, for: $notifiable))
            ->line("Si vous n'attendez aucun objet de cette personne, refusez la cession.")
            ->salutation("L'équipe GesKa");
    }
}
