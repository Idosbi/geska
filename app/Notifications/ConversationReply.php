<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * À un visiteur sans compte : le déclarant a répondu à son message
 * (docs/regles-et-parcours.md, section 9). La réponse est relayée par email, sans
 * l'adresse du déclarant ; le lien signé mène à la conversation, où il peut répondre.
 */
class ConversationReply extends Notification
{
    public function __construct(
        public readonly ContactMessage $reply,
        public readonly string $url,
    ) {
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
        $title = $this->reply->declaration->title;

        return (new MailMessage)
            ->subject('GesKa — Réponse au sujet de « '.$title.' »')
            ->line('Le déclarant de « '.$title.' » a répondu à votre message :')
            ->line('« '.$this->reply->message.' »')
            ->action('Lire et répondre', $this->url)
            ->line('Ne répondez pas à cet email : utilisez le bouton ci-dessus. Ce lien vous est personnel, ne le partagez pas.')
            ->salutation("L'équipe GesKa");
    }
}
