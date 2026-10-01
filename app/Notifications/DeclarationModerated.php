<?php

namespace App\Notifications;

use App\Enums\NotifyChannel;
use App\Models\User;
use App\Support\Space;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Au déclarant : l'équipe GesKa a corrigé ou supprimé sa déclaration
 * (docs/regles-et-parcours.md, section 14). Une suppression est toujours motivée.
 */
class DeclarationModerated extends Notification
{
    /**
     * @param string $action "edited", "deleted" ou "restored" (sortie de la corbeille)
     * @param string|null $link page détails (modification) ; la liste pour une suppression
     */
    public function __construct(
        public readonly string $action,
        public readonly string $objectTitle,
        public readonly ?int $declarationId = null,
        public readonly ?string $listKey = null,
        public readonly ?string $reason = null,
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
            'title' => match ($this->action) {
                'deleted' => 'Déclaration supprimée par l\'équipe GesKa',
                'restored' => 'Déclaration rétablie par l\'équipe GesKa',
                default => 'Déclaration corrigée par l\'équipe GesKa',
            },
            'message' => match ($this->action) {
                'deleted' => '« '.$this->objectTitle.' » a été supprimée. Motif : '.$this->reason,
                'restored' => '« '.$this->objectTitle.' » avait été supprimée : elle est de nouveau en ligne.',
                default => '« '.$this->objectTitle.' » a été corrigée. Consultez-la pour vérifier les informations.',
            },
            'link' => $this->link($notifiable, absolute: false),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->toArray($notifiable);

        return (new MailMessage)
            ->subject('GesKa — '.$data['title'])
            ->line($data['message'])
            ->action($this->action === 'deleted' ? 'Voir mes déclarations' : 'Voir la déclaration', $this->link($notifiable))
            ->line('Une question ? Répondez depuis « Aide et support ».')
            ->salutation("L'équipe GesKa");
    }

    private function link(User $notifiable, bool $absolute = true): string
    {
        return $this->action === 'deleted' || ! $this->declarationId
            ? Space::route($this->listKey ?? 'home', [], $absolute, $notifiable)
            : Space::route('declarations.show', $this->declarationId, $absolute, $notifiable);
    }
}
