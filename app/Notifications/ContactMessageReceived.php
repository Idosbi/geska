<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use App\Models\ContactMessage;
use App\Support\Space;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Au déclarant : quelqu'un l'a contacté depuis « Parcourir »
 * (docs/regles-et-parcours.md, sections 9 et 10). Par email, le message est
 * relayé avec Reply-To vers l'expéditeur : le déclarant répond directement,
 * sans que l'expéditeur n'ait jamais vu son adresse.
 */
class ContactMessageReceived extends Notification
{
    public function __construct(public readonly ContactMessage $contactMessage)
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
     * @return array{title: string, message: string, link: string, contact_message_id: int}
     */
    public function toArray(object $notifiable): array
    {
        $message = $this->contactMessage;

        return [
            'title' => 'Nouveau message au sujet de « '.$message->declaration->title.' »',
            'message' => $message->sender_name.' vous a écrit depuis GesKa.',
            'link' => Space::route('inbox', ['onglet' => 'messages'], false, $notifiable),
            'contact_message_id' => $message->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = $this->contactMessage;

        return (new MailMessage)
            ->subject('GesKa — Message au sujet de « '.$message->declaration->title.' »')
            ->replyTo($message->sender_email, $message->sender_name)
            ->line($message->sender_name.' vous a écrit au sujet de votre déclaration « '.$message->declaration->title.' » :')
            ->line('« '.$message->message.' »')
            ->line('Répondez simplement à cet email : votre réponse lui parviendra directement.')
            ->action('Voir mes messages', Space::route('inbox', ['onglet' => 'messages'], for: $notifiable))
            ->salutation("L'équipe GesKa");
    }
}
