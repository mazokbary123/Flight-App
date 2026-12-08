<?php

declare(strict_types=1);

namespace App\Utils;

use InvalidArgumentException;

/**
 * JSON Web Token signé HS256 (HMAC-SHA256), sans dépendance externe.
 *
 * Un JWT = trois parties en base64url séparées par des points :
 *   en-tête . contenu (claims) . signature
 *   eyJhbGciOi... . eyJzdWIiOjEs... . 3q2-7wR...
 *
 * - L'en-tête dit comment le jeton est signé : {"alg":"HS256","typ":"JWT"}.
 * - Le contenu porte les informations : {"sub":1,"email":"alice@example.com","iat":...,"exp":...}.
 *   Il est seulement encodé, PAS chiffré : n'y mettez jamais de secret.
 * - La signature = HMAC-SHA256(en-tête . contenu, JWT_SECRET). Sans le secret,
 *   impossible de modifier le contenu (ex. changer "sub") sans casser la signature.
 */
final class Jwt
{
    /** Longueur minimale du secret (32 caractères, comme 256 bits en hexadécimal court). */
    public const MIN_SECRET_LENGTH = 32;

    private const HEADER = ['alg' => 'HS256', 'typ' => 'JWT'];

    /** @var string */
    private $secret;

    public function __construct(string $secret)
    {
        if (strlen($secret) < self::MIN_SECRET_LENGTH) {
            throw new InvalidArgumentException(
                'JWT_SECRET manquant ou trop court dans .env (au moins ' . self::MIN_SECRET_LENGTH . ' caractères). '
                . 'Générez-en un avec : php -r "echo bin2hex(random_bytes(32));"'
            );
        }
        $this->secret = $secret;
    }

    /**
     * Crée un jeton valable $ttl secondes. Ajoute « iat » (émis le) et « exp » (expire le).
     *
     * @param array<string, mixed> $claims
     */
    public function encode(array $claims, int $ttl, ?int $now = null): string
    {
        $now = $now ?? time();
        $claims['iat'] = $now;
        $claims['exp'] = $now + $ttl;

        $header = self::base64UrlEncode(self::json(self::HEADER));
        $payload = self::base64UrlEncode(self::json($claims));

        return $header . '.' . $payload . '.' . $this->sign($header . '.' . $payload);
    }

    /**
     * Retourne le contenu si la signature est bonne et le jeton non expiré, sinon null.
     *
     * @return array<string, mixed>|null
     */
    public function decode(string $token, ?int $now = null): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$header, $payload, $signature] = $parts;

        // 1. Signature : comparaison à temps constant
        if (!hash_equals($this->sign($header . '.' . $payload), $signature)) {
            return null;
        }

        // 2. Algorithme : on n'accepte que HS256 (refuse "alg":"none")
        $decodedHeader = self::jsonDecode(self::base64UrlDecode($header));
        if ($decodedHeader === null || ($decodedHeader['alg'] ?? null) !== 'HS256') {
            return null;
        }

        // 3. Expiration
        $claims = self::jsonDecode(self::base64UrlDecode($payload));
        if ($claims === null || !isset($claims['exp']) || !is_int($claims['exp'])) {
            return null;
        }
        if ($claims['exp'] <= ($now ?? time())) {
            return null;
        }

        return $claims;
    }

    private function sign(string $data): string
    {
        return self::base64UrlEncode(hash_hmac('sha256', $data, $this->secret, true));
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function json(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function jsonDecode(string $json): ?array
    {
        $data = json_decode($json, true);

        return is_array($data) ? $data : null;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        return (string) base64_decode(strtr($data, '-_', '+/'), true);
    }
}
