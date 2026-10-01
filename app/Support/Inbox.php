<?php

namespace App\Support;

use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

/**
 * Boîte de réception de l'espace (citoyen ou autorité) : les notifications du
 * site et les messages reçus via « Contacter », dans une seule liste.
 *
 * La notification « Nouveau message » (ContactMessageReceived) sert à la cloche
 * et à l'email ; dans la boîte, seul le message lui-même apparaît (pas de doublon).
 */
final class Inbox
{
    public const TABS = ['tout' => 'Tout', 'notifications' => 'Notifications', 'messages' => 'Messages'];

    /** Notifications de la boîte : toutes, sauf les « Nouveau message » */
    public static function notifications(User $user): MorphMany
    {
        return $user->notifications()->where('type', '!=', ContactMessageReceived::class);
    }

    /** @return Builder<ContactMessage> */
    public static function messages(User $user): Builder
    {
        return ContactMessage::receivedBy($user)->with('declaration');
    }

    /**
     * Éléments d'un onglet, du plus récent au plus ancien. Chaque élément est
     * une DatabaseNotification ou un ContactMessage.
     *
     * @return Collection<int, DatabaseNotification|ContactMessage>
     */
    public static function items(User $user, string $tab): Collection
    {
        $notifications = $tab === 'messages' ? collect() : self::notifications($user)->get();
        $messages = $tab === 'notifications' ? collect() : self::messages($user)->get();

        return $notifications->concat($messages)->sortByDesc('created_at')->values();
    }

    /** @return array{notifications: int, messages: int} non lus par onglet */
    public static function unreadCounts(User $user): array
    {
        return [
            'notifications' => self::notifications($user)->whereNull('read_at')->count(),
            'messages' => ContactMessage::receivedBy($user)->unread()->count(),
        ];
    }

    /** Non lus au total (compteur du menu) */
    public static function unreadCount(User $user): int
    {
        return array_sum(self::unreadCounts($user));
    }

    /** Lire un message marque aussi sa notification « Nouveau message » comme lue */
    public static function markMessageRead(User $user, ContactMessage $message): void
    {
        $message->forceFill(['read_at' => now()])->save();

        $user->unreadNotifications()
            ->where('type', ContactMessageReceived::class)
            ->get()
            ->filter(fn (DatabaseNotification $n) => ($n->data['contact_message_id'] ?? null) === $message->id)
            ->each->markAsRead();
    }

    /** « Tout marquer lu » : notifications et messages */
    public static function markAllRead(User $user): void
    {
        $user->unreadNotifications->markAsRead();
        ContactMessage::receivedBy($user)->unread()->update(['read_at' => now()]);
    }

    /** Pictogramme d'une notification, selon son type */
    public static function icon(DatabaseNotification $notification): string
    {
        return match (class_basename($notification->type)) {
            'MatchFound' => 'sparkles',
            'RestitutionStarted' => 'handshake',
            'RestitutionCompleted' => 'party-popper',
            // Objet perdu ou volé vérifié : alerte urgente
            'ObjectConsulted' => empty($notification->data['urgent']) ? 'eye' : 'siren',
            'ContactMessageReceived' => 'mail',
            'AccountDeletionRefused' => 'user-x',
            'DeclarationModerated' => 'shield-alert',
            'RestitutionModerated' => 'gavel',
            default => 'bell',
        };
    }
}
