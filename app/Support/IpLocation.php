<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Ville approximative d'une adresse IP, par un service externe de géolocalisation
 * (`geska.geoip.url`, vide = désactivé). Sert à dire au déclarant d'où son objet
 * a été vérifié. Approximatif par nature : la ville est celle du fournisseur
 * d'accès, pas de la personne. Une panne ou une adresse locale ne donne rien —
 * la vérification, elle, n'est jamais bloquée.
 */
final class IpLocation
{
    public static function city(string $ip): ?string
    {
        $url = (string) config('geska.geoip.url');

        // Adresses privées ou réservées (réseau local, développement) : rien à chercher
        if ($url === '' || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        // Une même adresse n'est demandée qu'une fois par jour ('' = aucune ville trouvée)
        $city = Cache::remember('geoip:'.hash('sha256', $ip), now()->addDay(), function () use ($url, $ip) {
            try {
                $data = Http::timeout(2)->acceptJson()->get(str_replace('{ip}', $ip, $url))->json();
            } catch (Throwable) {
                return '';
            }

            if (! is_array($data) || ! is_string($data['city'] ?? null) || trim($data['city']) === '') {
                return '';
            }

            // Hors du Burkina Faso, le pays est précisé : « Abidjan (Côte d'Ivoire) »
            $abroad = is_string($data['country'] ?? null) && ($data['country_code'] ?? 'BF') !== 'BF';

            return mb_substr(trim($data['city']).($abroad ? ' ('.$data['country'].')' : ''), 0, 80);
        });

        return $city !== '' ? $city : null;
    }
}
