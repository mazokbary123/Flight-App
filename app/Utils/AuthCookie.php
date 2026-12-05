<?php

declare(strict_types=1);

namespace App\Utils;

use flight\util\Collection;

/**
 * Cookie « auth_token » qui transporte le JWT entre le navigateur et le serveur.
 *
 * - HttpOnly : JavaScript ne peut pas le lire (protège contre le vol par XSS).
 * - SameSite=Lax : pas envoyé sur les POST venant d'un autre site.
 * - Secure : seulement en HTTPS quand le site est servi en HTTPS.
 */
class AuthCookie
{
    public const NAME = 'auth_token';

    /** @var Collection Cookies reçus avec la requête */
    private $cookies;

    /** @var bool */
    private $secure;

    /** @var string|null|false false = pas modifié pendant cette requête */
    private $changed = false;

    public function __construct(Collection $cookies, bool $secure)
    {
        $this->cookies = $cookies;
        $this->secure = $secure;
    }

    public function get(): ?string
    {
        if ($this->changed !== false) {
            return $this->changed;
        }
        $value = $this->cookies[self::NAME] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function set(string $token, int $expiresAt): void
    {
        $this->changed = $token;
        $this->send($token, $expiresAt);
    }

    public function clear(): void
    {
        $this->changed = null;
        $this->send('', 1);
    }

    /** Envoie l'en-tête Set-Cookie (remplacé dans les tests). */
    protected function send(string $value, int $expiresAt): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie(self::NAME, $value, [
            'expires' => $expiresAt,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $this->secure,
        ]);
    }
}
