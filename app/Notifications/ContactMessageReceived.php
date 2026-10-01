<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use App\Models\ContactMessage;
use App\Support\Space;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Nouveau message dans une conversation (docs/regles-et-parcours.md, sections 9
 * et 10) : au déclarant quand on le contacte ou qu'on lui répond, à la personne
 * qui l'a contacté quand il répond. L'email relaie le texte sans aucune adresse
 * (pas de Reply-To) : on répond sur GesKa, où la conversation reste privée.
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
        $toDeclarant = $this->toDeclarant($notifiable);

        return [
            'title' => ($toDeclarant ? 'Nouveau message' : 'Réponse').' au sujet de « '.$message->declaration->title.' »',
            'message' => $this->author($notifiable).' vous a '.($toDeclarant ? 'écrit' : 'répondu').' sur GesKa.',
            'link' => Space::route('inbox', ['ouvrir' => 'm-'.$this->threadId()], false, $notifiable),
            // Premier message du fil : la cloche ouvre la conversation, et la lire marque cette notification lue
            'contact_message_id' => $this->threadId(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = $this->contactMessage;

        return (new MailMessage)
            ->subject('GesKa — '.$this->toArray($notifiable)['title'])
            ->line($this->author($notifiable).' vous a écrit au sujet de « '.$message->declaration->title.' » :')
            ->line('« '.$message->message.' »')
            ->action('Lire et répondre', Space::route('inbox', ['ouvrir' => 'm-'.$this->threadId()], for: $notifiable))
            ->line('Ne répondez pas à cet email : répondez depuis GesKa, vos coordonnées y restent privées.')
            ->salutation("L'équipe GesKa");
    }

    private function threadId(): int
    {
        return $this->contactMessage->parent_id ?? $this->contactMessage->id;
    }

    private function toDeclarant(object $notifiable): bool
    {
        return $notifiable->id === $this->contactMessage->declaration->user_id;
    }

    /** Le déclarant voit le nom de celui qui lui écrit ; l'inverse jamais (section 9) */
    private function author(object $notifiable): string
    {
        return $this->toDeclarant($notifiable) ? $this->contactMessage->sender_name : 'Le déclarant';
    }
}
