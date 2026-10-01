<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Réglages modifiables depuis l'admin (docs/regles-et-parcours.md, section 14).
 * Les valeurs par défaut restent dans config/geska.php ; celles enregistrées
 * en base les remplacent au démarrage, si bien que le reste du code continue
 * de lire config('geska.*').
 */
final class Settings
{
    /** Clés de config/geska.php modifiables depuis l'admin */
    public const KEYS = ['cities', 'brands.phone', 'brands.computer', 'restitution_stale_days', 'trash_days', 'contact.email', 'faq'];

    private const CACHE_KEY = 'geska.settings';

    /** Remplace les valeurs de config/geska.php par celles enregistrées (AppServiceProvider) */
    public static function apply(): void
    {
        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, fn () => DB::table('settings')->pluck('value', 'key')->all());
        } catch (Throwable) {
            return; // base pas encore migrée (installation, tests)
        }

        foreach (self::KEYS as $key) {
            if (isset($stored[$key])) {
                config(['geska.'.$key => json_decode($stored[$key], true)]);
            }
        }
    }

    /**
     * @param array<string, mixed> $values clé de self::KEYS => valeur
     */
    public static function save(array $values): void
    {
        foreach (array_intersect_key($values, array_flip(self::KEYS)) as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => json_encode($value, JSON_UNESCAPED_UNICODE), 'updated_at' => now()],
            );
        }

        Cache::forget(self::CACHE_KEY);
        self::apply();
    }
}
