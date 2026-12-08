<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Petits outils de jetons et de dates.
 *
 * - generate() : 32 octets aléatoires (CSPRNG) en hexadécimal (jeton CSRF)
 * - now()      : date UTC au même format que datetime('now') de SQLite
 */
final class Token
{
    public static function generate(int $bytes = 32): string
    {
        return bin2hex(random_bytes(max(16, $bytes)));
    }

    public static function now(int $offsetSeconds = 0): string
    {
        return gmdate('Y-m-d H:i:s', time() + $offsetSeconds);
    }
}
