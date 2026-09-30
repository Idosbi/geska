<?php

namespace App\Services;

use App\Models\Declaration;
use App\Models\User;
use App\Notifications\ObjectConsulted;
use Illuminate\Support\Facades\DB;

/**
 * Suivi des vérifications positives (docs/regles-et-parcours.md, section 8) :
 * - le déclarant est prévenu qu'on a vérifié le numéro de son objet, sans savoir
 *   qui — un visiteur non connecté ou un utilisateur —, au plus une fois par
 *   24 h pour une même personne (son compte, ou son adresse IP) ;
 * - celui qui a vérifié le numéro exact peut laisser un message au déclarant,
 *   même pour un objet absent de Parcourir (fiche C'est à moi) : mémorisé en
 *   session, par compte ou pour le visiteur ;
 * - jamais pour une autorité (elle voit déjà le déclarant ; ne pas alerter
 *   pendant une enquête) ni pour son propre objet.
 */
final class ObjectConsultation
{
    private const SESSION_KEY = 'verified_declarations';

    public function afterVerification(?User $viewer, VerificationResult $result, string $ip): void
    {
        $declaration = $result->declaration;
        if (! $declaration || $viewer?->isAuthority() || $declaration->user_id === $viewer?->id) {
            return;
        }

        $key = self::sessionKey($viewer);
        $ids = session($key, []);
        if (! in_array($declaration->id, $ids, true)) {
            session()->put($key, [...$ids, $declaration->id]);
        }

        $this->record($viewer, $declaration, $ip);
    }

    /** A vérifié le numéro exact de cet objet : peut laisser un message à son déclarant */
    public function canContact(?User $viewer, Declaration $declaration): bool
    {
        return ! $viewer?->isAuthority() && in_array($declaration->id, session(self::sessionKey($viewer), []), true);
    }

    private function record(?User $viewer, Declaration $declaration, string $ip): void
    {
        // Un même consultant : son compte, sinon son adresse IP (jamais stockée en clair)
        $visitor = $viewer ? 'user:'.$viewer->id : 'ip:'.hash('sha256', $ip.config('app.key'));

        $alreadyToday = DB::table('declaration_consultations')
            ->where('declaration_id', $declaration->id)
            ->where('visitor_key', $visitor)
            ->where('created_at', '>=', now()->subDay())
            ->exists();

        DB::table('declaration_consultations')->insert([
            'declaration_id' => $declaration->id,
            'user_id' => $viewer?->id,
            'visitor_key' => $visitor,
            'created_at' => now(),
        ]);

        if (! $alreadyToday) {
            $declaration->user->notify(new ObjectConsulted($declaration, now(), anonymous: $viewer === null));
        }
    }

    /** Clé propre au compte (ou au visiteur) : une vérification ne profite jamais à un autre */
    private static function sessionKey(?User $viewer): string
    {
        return self::SESSION_KEY.'.'.($viewer ? $viewer->id : 'visiteur');
    }
}
