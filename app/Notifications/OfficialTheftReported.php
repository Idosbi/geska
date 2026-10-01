<?php

namespace App\Notifications;

use App\Models\Declaration;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Au détenteur d'une fiche "C'est à moi" : une autorité (police, gendarmerie) a
 * déclaré son appareil volé (docs/regles-et-parcours.md, section 8). La fiche est
 * retirée de ses objets ; il est invité à se présenter au service, seul habilité
 * à établir à qui l'appareil appartient. Toujours dans la cloche et par email.
 */
class OfficialTheftReported extends Notification
{
    public readonly string $objectTitle;

    public readonly string $identifierLabel;

    public readonly ?string $identifier;

    public readonly string $authorityName;

    public readonly ?string $authorityCity;

    public function __construct(Declaration $record, User $authority)
    {
        // Valeurs figées : la fiche part à la corbeille
        $this->objectTitle = $record->title;
        $this->identifierLabel = $record->identifierLabel();
        $this->identifier = $record->identifier;
        $this->authorityName = $authority->name;
        $this->authorityCity = $authority->city;
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * @return array{title: string, message: string, urgent: bool}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Votre appareil a été déclaré volé par une autorité',
            'message' => "« {$this->objectTitle} » ({$this->identifierLabel} {$this->identifier}) a été déclaré volé par {$this->authorityName}"
                .($this->authorityCity ? " ({$this->authorityCity})" : '')
                .". Il a été retiré de vos objets « C'est à moi ». Veuillez vous rendre à {$this->authorityName} pour en savoir plus.",
            'urgent' => true,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject('GesKa — '.$data['title'])
            ->line($data['message'])
            ->line("GesKa n'est pas habilité à établir à qui appartient un appareil : seul ce service peut vous renseigner.")
            ->salutation("L'équipe GesKa");
    }
}
