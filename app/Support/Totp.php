<?php

namespace App\Support;

/**
 * Codes à 6 chiffres d'une application d'authentification (Google Authenticator,
 * Microsoft Authenticator, Authy...) : TOTP, RFC 6238 — SHA-1, 30 secondes.
 */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PERIOD = 30;

    /** Clé secrète de 160 bits, en base32 (32 caractères) */
    public static function generateSecret(): string
    {
        $bits = '';
        foreach (str_split(random_bytes(20)) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        return implode('', array_map(fn (string $chunk) => self::ALPHABET[bindec($chunk)], str_split($bits, 5)));
    }

    /** Code valable pour la période contenant $timestamp */
    public static function code(string $secret, ?int $timestamp = null): string
    {
        $counter = intdiv($timestamp ?? time(), self::PERIOD);
        $hash = hash_hmac('sha1', pack('J', $counter), self::decode($secret), true);
        $offset = ord($hash[19]) & 0x0F;
        $value = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($value % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    /** Code de la période en cours, ou de la précédente / suivante (horloge du téléphone décalée) */
    public static function verify(string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        foreach ([-1, 0, 1] as $drift) {
            if (hash_equals(self::code($secret, time() + $drift * self::PERIOD), $code)) {
                return true;
            }
        }

        return false;
    }

    /** Clé affichée par groupes de 4, plus facile à recopier */
    public static function display(string $secret): string
    {
        return implode(' ', str_split($secret, 4));
    }

    private static function decode(string $secret): string
    {
        $bits = '';
        foreach (str_split(strtoupper($secret)) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }

        return implode('', array_map(fn (string $byte) => chr(bindec($byte)), str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8)));
    }
}
