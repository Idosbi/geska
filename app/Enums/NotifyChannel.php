<?php

namespace App\Enums;

/**
 * Canal des notifications hors site (section 10). La cloche du tableau de
 * bord reçoit toujours tout. WhatsApp : choix enregistré, envoi réel plus tard.
 */
enum NotifyChannel: string
{
    case Email = 'email';
    case Whatsapp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::Whatsapp => 'WhatsApp',
        };
    }
}
