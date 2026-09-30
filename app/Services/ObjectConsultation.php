<?php

namespace App\Services;

use App\Models\Declaration;
use App\Models\User;
use App\Notifications\ObjectConsulted;
use Illuminate\Support\Facades\DB;

/**
 * Fiche d'un objet consultée après vérification de son numéro
 * (docs/regles-et-parcours.md, sections 8 et 9) :
 * - seul un citoyen connecté qui vient de vérifier le numéro EXACT peut ouvrir
 *   la fiche (mémorisé en session : on ne l'ouvre pas en devinant l'adresse) ;
 * - le déclarant est prévenu, sans savoir qui a consulté, au plus une fois
 *   par 24 h pour un même consultant ;
 * - l'autorité voit déjà tout dans sa vérification : pas de fiche, pas de
 *   notification (ne pas alerter pendant une enquête).
 */
final class ObjectConsultation
{
    private const SESSION_KEY = 'verified_declarations';

    /** Après une vérification positive : la fiche devient consultable pour ce citoyen */
    public function rememberVerified(?User $viewer, VerificationResult $result): void
    {
        $declaration = $result->declaration;
        if (! $viewer?->isCitizen() || ! $declaration || $declaration->user_id === $viewer->id) {
            return;
        }

        $key = self::sessionKey($viewer);
        $ids = session($key, []);
        if (! in_array($declaration->id, $ids, true)) {
            session()->put($key, [...$ids, $declaration->id]);
        }
    }

    public function canConsult(User $viewer, Declaration $declaration): bool
    {
        return $viewer->isCitizen() && in_array($declaration->id, session(self::sessionKey($viewer), []), true);
    }

    /** Clé propre au compte : une vérification ne profite jamais à un autre utilisateur */
    private static function sessionKey(User $viewer): string
    {
        return self::SESSION_KEY.'.'.$viewer->id;
    }

    /** Enregistre la consultation et prévient le déclarant si c'est la première depuis 24 h */
    public function record(User $viewer, Declaration $declaration): void
    {
        $alreadyToday = DB::table('declaration_consultations')
            ->where('declaration_id', $declaration->id)
            ->where('user_id', $viewer->id)
            ->where('created_at', '>=', now()->subDay())
            ->exists();

        DB::table('declaration_consultations')->insert([
            'declaration_id' => $declaration->id,
            'user_id' => $viewer->id,
            'created_at' => now(),
        ]);

        if (! $alreadyToday) {
            $declaration->user->notify(new ObjectConsulted($declaration, now()));
        }
    }
}
