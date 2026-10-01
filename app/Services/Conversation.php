<?php

namespace App\Services;

use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use App\Notifications\ConversationReply;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Conversation ouverte par un message « Contacter » (docs/regles-et-parcours.md,
 * section 9) : les deux participants — le déclarant de l'objet et la personne qui
 * l'a contacté — se répondent sur GesKa, sans jamais voir l'email de l'autre.
 *
 * La personne qui a écrit sans compte (visiteur) n'a pas de boîte de réception :
 * chaque réponse du déclarant lui est relayée par email, avec un lien signé vers
 * la conversation, où elle peut lire et répondre.
 */
final class Conversation
{
    /**
     * Ajoute une réponse au fil et prévient son destinataire.
     *
     * @param ContactMessage $root   premier message du fil
     * @param User|null      $author participant connecté ; null = le visiteur qui a ouvert le fil
     */
    public function reply(ContactMessage $root, ?User $author, string $text): ContactMessage
    {
        $reply = new ContactMessage([
            'sender_name' => $author?->name ?? $root->sender_name,
            'sender_email' => $author?->email ?? $root->sender_email,
            'message' => $text,
        ]);
        $reply->declaration()->associate($root->declaration_id);
        $reply->parent()->associate($root);
        $reply->sender()->associate($author);
        $reply->save();
        $root->unsetRelation('replies');

        if (! $reply->isFromDeclarant($root)) {
            // De la personne qui a ouvert le fil, vers le déclarant
            $root->declaration->user->notify(new ContactMessageReceived($reply));
        } elseif ($root->sender) {
            // Du déclarant, vers un utilisateur de GesKa : dans sa boîte de réception
            $root->sender->notify(new ContactMessageReceived($reply));
        } else {
            // Du déclarant, vers un visiteur sans compte : relayé par email
            Notification::route('mail', $root->sender_email)->notify(new ConversationReply($reply, self::visitorUrl($root)));
        }

        return $reply;
    }

    /** Lien signé donnant au visiteur accès à sa conversation, et à elle seule */
    public static function visitorUrl(ContactMessage $root): string
    {
        return URL::signedRoute('conversation.show', ['message' => $root->id]);
    }
}
