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
 * ou non, et la ville approximative ; au plus une fois par 24 h pour un même
 * consultant. Urgente pour un objet perdu ou volé : il est peut-être revendu.
 */
class ObjectConsulted extends Notification
{
    /**
     * Conseils de sécurité joints à l'alerte urgente (objet perdu ou volé vérifié) :
     * dans l'email, dans la notification ouverte et sur la page de l'objet
     * (composant x-safety-advice).
     */
    public const ADVICE = [
        "Si la personne vous écrit, répondez-lui depuis GesKa : vos coordonnées restent privées.",
        "N'allez jamais seul à un rendez-vous pour récupérer l'objet, et choisissez un lieu public.",
        "Ne payez jamais pour récupérer votre objet : c'est le signe d'une arnaque. Signalez le message à l'équipe.",
        "S'il a été volé, prévenez la police ou la gendarmerie, avec le numéro de l'objet et la date de cette vérification.",
    ];

    public function __construct(
        public readonly Declaration $declaration,
        public readonly Carbon $consultedAt,
        public readonly bool $anonymous = false,
        public readonly ?string $city = null,
        public readonly bool $urgent = false,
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
     * @return array{title: string, message: string, link: string, declaration_id: int, urgent: bool}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => match (true) {
                $this->urgent => 'Alerte : votre objet perdu vient d\'être vérifié',
                $this->declaration->type === DeclarationType::Found => 'Un objet que vous avez déclaré a été vérifié',
                default => 'Votre objet a été vérifié',
            },
            'message' => $this->message(),
            'link' => Space::route('declarations.show', $this->declaration, false, $notifiable),
            'declaration_id' => $this->declaration->id,
            'urgent' => $this->urgent,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('GesKa — '.$this->toArray($notifiable)['title'])
            ->line($this->message())
            ->line($this->urgent
                ? "Quelqu'un l'a peut-être en main ou se le voit proposer à la vente. S'il vous écrit depuis GesKa, son message arrivera dans votre boîte de réception."
                : "Si quelqu'un détient cet objet, il peut vous écrire depuis GesKa.");

        if ($this->urgent) {
            $mail->line('**Que faire maintenant ?**');
            foreach (self::ADVICE as $advice) {
                $mail->line('• '.$advice);
            }
        }

        return $mail
            ->action('Voir l\'objet', Space::route('declarations.show', $this->declaration, for: $notifiable))
            ->salutation("L'équipe GesKa");
    }

    private function message(): string
    {
        return 'Le numéro de « '.$this->declaration->title.' » a été vérifié par '
            .($this->anonymous ? 'un visiteur non connecté' : 'un utilisateur de GesKa')
            .($this->city ? ', depuis '.$this->city : '')
            .', le '.$this->consultedAt->isoFormat('D MMMM YYYY [à] HH[h]mm').'.';
    }
}
