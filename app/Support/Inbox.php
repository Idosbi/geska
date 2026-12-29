<?php

namespace App\Support;

use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Boîte de réception de l'espace (citoyen ou autorité) : les notifications du
 * site et les conversations (« Contacter »), dans une seule liste.
 *
 * Une conversation est représentée par son premier message (ContactMessage sans
 * parent), ses réponses chargées avec lui. Elle apparaît chez ses deux
 * participants : le déclarant de l'objet et la personne qui l'a contacté.
 *
 * La notification « Nouveau message » (ContactMessageReceived) sert à la cloche
 * et à l'email ; dans la boîte, seule la conversation apparaît (pas de doublon).
 */
final class Inbox
{
    public const TABS = ['tout' => 'Tout', 'notifications' => 'Notifications', 'messages' => 'Messages'];

    /** Notifications de la boîte : toutes, sauf les « Nouveau message » */
    public static function notifications(User $user): MorphMany
    {
        return $user->notifications()->where('type', '!=', ContactMessageReceived::class);
    }

    /**
     * Conversations de l'utilisateur, avec leurs réponses.
     *
     * @return Collection<int, ContactMessage>
     */
    public static function threads(User $user): Collection
    {
        return ContactMessage::threadsOf($user)->with(['declaration.user', 'replies'])->get();
    }

    /**
     * Éléments d'un onglet, du plus récent au plus ancien (une conversation :
     * selon son dernier message). Chaque élément est une DatabaseNotification ou
     * le premier message d'une conversation.
     *
     * @return Collection<int, DatabaseNotification|ContactMessage>
     */
    public static function items(User $user, string $tab): Collection
    {
        $notifications = $tab === 'messages' ? collect() : self::notifications($user)->get();
        $threads = $tab === 'notifications' ? collect() : self::threads($user);

        return $notifications->concat($threads)->sortByDesc(fn ($item) => self::date($item))->values();
    }

    /**
     * Identifiant d'un élément dans l'adresse (?ouvrir=) : "n-<id>" pour une
     * notification, "m-<id>" pour une conversation.
     */
    public static function key(DatabaseNotification|ContactMessage $item): string
    {
        return ($item instanceof ContactMessage ? 'm-' : 'n-').$item->id;
    }

    /** Date de l'élément dans la liste : celle du dernier message pour une conversation */
    public static function date(DatabaseNotification|ContactMessage $item): Carbon
    {
        return $item instanceof ContactMessage ? $item->thread()->last()->created_at : $item->created_at;
    }

    /**
     * Messages d'une conversation adressés à l'utilisateur et pas encore lus.
     *
     * @return Collection<int, ContactMessage>
     */
    public static function unreadIn(ContactMessage $thread, User $user): Collection
    {
        return $thread->thread()->filter(fn (ContactMessage $m) => ! $m->read_at && $m->isAddressedTo($user, $thread))->values();
    }

    public static function isUnread(DatabaseNotification|ContactMessage $item, User $user): bool
    {
        return $item instanceof ContactMessage ? self::unreadIn($item, $user)->isNotEmpty() : ! $item->read_at;
    }

    /**
     * Nom de l'autre participant, vu par l'utilisateur. La personne qui a ouvert
     * la conversation ne voit jamais le nom du déclarant (section 9).
     */
    public static function counterpart(ContactMessage $thread, User $user): string
    {
        return $thread->declaration?->user_id === $user->id ? $thread->sender_name : 'le déclarant';
    }

    /** Ouvrir un élément le marque comme lu (une conversation : ses messages reçus et leurs notifications) */
    public static function markRead(User $user, DatabaseNotification|ContactMessage $item): void
    {
        if (! $item instanceof ContactMessage) {
            $item->read_at ?: $item->markAsRead();

            return;
        }

        self::unreadIn($item, $user)->each(fn (ContactMessage $m) => $m->forceFill(['read_at' => now()])->save());

        $user->unreadNotifications()
            ->where('type', ContactMessageReceived::class)
            ->get()
            ->filter(fn (DatabaseNotification $n) => ($n->data['contact_message_id'] ?? null) === $item->id)
            ->each->markAsRead();
    }

    /** @return array{notifications: int, messages: int} non lus par onglet (messages : conversations avec du nouveau) */
    public static function unreadCounts(User $user): array
    {
        return [
            'notifications' => self::notifications($user)->whereNull('read_at')->count(),
            'messages' => self::threads($user)->filter(fn (ContactMessage $t) => self::isUnread($t, $user))->count(),
        ];
    }

    /** Non lus au total (compteur du menu) */
    public static function unreadCount(User $user): int
    {
        return array_sum(self::unreadCounts($user));
    }

    /** « Tout marquer lu » : notifications et conversations */
    public static function markAllRead(User $user): void
    {
        self::threads($user)->each(fn (ContactMessage $t) => self::markRead($user, $t));
        $user->unreadNotifications->markAsRead();
    }

    /** Pictogramme d'une notification, selon son type */
    public static function icon(DatabaseNotification $notification): string
    {
        return match (class_basename($notification->type)) {
            'MatchFound' => 'sparkles',
            'RestitutionStarted' => 'handshake',
            'RestitutionCompleted' => 'party-popper',
            'RestitutionReminder' => 'clock',
            // Objet perdu ou volé vérifié : alerte urgente
            'ObjectConsulted' => empty($notification->data['urgent']) ? 'eye' : 'siren',
            'OfficialTheftReported', 'RegisteredObjectFound' => 'siren',
            'ContactMessageReceived' => 'mail',
            'AccountDeletionRefused' => 'user-x',
            'DeclarationModerated' => 'shield-alert',
            'RestitutionModerated' => 'gavel',
            'OwnershipTransferOffered', 'OwnershipTransferAnswered' => 'arrow-right-left',
            default => 'bell',
        };
    }
}
