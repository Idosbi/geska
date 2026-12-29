<?php

namespace App\Services;

use App\Enums\DeclarationEventType;
use App\Enums\DeclarationType;
use App\Models\Declaration;
use App\Models\User;
use App\Notifications\ObjectConsulted;
use App\Support\IpLocation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Suivi des vérifications positives (docs/regles-et-parcours.md, section 8) :
 * - le déclarant est prévenu qu'on a vérifié le numéro de son objet, sans savoir
 *   qui — un visiteur non connecté ou un utilisateur —, au plus une fois par
 *   24 h pour une même personne (son compte, ou son adresse IP), avec la ville
 *   approximative de la vérification. Alerte urgente pour un objet perdu ou volé ;
 *   simple ligne d'historique, sans notification, pour une fiche C'est à moi ;
 * - celui qui a vérifié le numéro exact peut laisser un message au déclarant,
 *   fiche C'est à moi comprise : c'est le seul moyen de lui écrire, mémorisé en
 *   session, par compte ou pour le visiteur ;
 * - jamais pour une autorité (elle voit déjà le déclarant ; ne pas alerter
 *   pendant une enquête) ni pour son propre objet.
 */
final class ObjectConsultation
{
    private const SESSION_KEY = 'verified_declarations';

    public function afterVerification(?User $viewer, VerificationResult $result, string $ip): void
    {
        if ($viewer?->isAuthority()) {
            return;
        }

        // Objet déclaré trouvé mais enregistré par un autre compte : sa fiche garde aussi
        // la trace de la vérification, et c'est à ce propriétaire qu'on peut écrire
        foreach (array_filter([$result->declaration, $result->ownerRecord]) as $declaration) {
            if ($declaration->user_id !== $viewer?->id) {
                if ($declaration->is($result->contactDeclaration())) {
                    $this->allowContact($viewer, $declaration);
                }
                $this->record($viewer, $declaration, $ip);
            }
        }
    }

    private function allowContact(?User $viewer, Declaration $declaration): void
    {
        $key = self::sessionKey($viewer);
        $ids = session($key, []);
        if (! in_array($declaration->id, $ids, true)) {
            session()->put($key, [...$ids, $declaration->id]);
        }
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

        $city = IpLocation::city($ip);

        DB::table('declaration_consultations')->insert([
            'declaration_id' => $declaration->id,
            'user_id' => $viewer?->id,
            'visitor_key' => $visitor,
            'city' => $city,
            'created_at' => now(),
        ]);

        if ($alreadyToday) {
            return;
        }

        // Toujours une ligne dans l'historique de l'objet
        $declaration->recordEvent(DeclarationEventType::Verified, data: array_filter(['anonymous' => $viewer === null, 'city' => $city]));

        // Fiche C'est à moi (objet pas perdu) : rien d'inquiétant, pas de notification.
        // Objet perdu ou volé : alerte urgente — il est peut-être en train d'être revendu.
        if ($declaration->type !== DeclarationType::Mine) {
            $declaration->user->notify(new ObjectConsulted(
                $declaration, now(), anonymous: $viewer === null, city: $city, urgent: $declaration->type === DeclarationType::Lost,
            ));
        }
    }

    /**
     * Vérifications du numéro de cet objet sur 7 jours, pour la page de l'objet :
     * voir s'il circule (section 8).
     *
     * @return array{week: int, last_at: ?Carbon, last_city: ?string}
     */
    public static function stats(Declaration $declaration): array
    {
        $last = DB::table('declaration_consultations')->where('declaration_id', $declaration->id)->latest('created_at')->latest('id')->first();

        return [
            'week' => DB::table('declaration_consultations')->where('declaration_id', $declaration->id)->where('created_at', '>=', now()->subDays(7))->count(),
            'last_at' => $last ? Carbon::parse($last->created_at) : null,
            'last_city' => $last?->city,
        ];
    }

    /** Clé propre au compte (ou au visiteur) : une vérification ne profite jamais à un autre */
    private static function sessionKey(?User $viewer): string
    {
        return self::SESSION_KEY.'.'.($viewer ? $viewer->id : 'visiteur');
    }
}
