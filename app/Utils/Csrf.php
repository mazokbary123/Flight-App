<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

/**
 * Jeton CSRF par session (synchronizer token).
 * Les formulaires POST envoient `_csrf` ; CsrfMiddleware le vérifie.
 */
class Csrf
{
    public const FIELD = '_csrf';
    private const SESSION_KEY = 'csrf_token';

    /** @var Session */
    private $session;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = Token::generate();
            $this->session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /**
     * @param mixed $submitted
     */
    public function isValid($submitted): bool
    {
        $expected = $this->session->get(self::SESSION_KEY);

        return is_string($submitted)
            && is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $submitted);
    }

    /** À appeler après connexion / déconnexion (changement de privilège). */
    public function rotate(): void
    {
        $this->session->set(self::SESSION_KEY, Token::generate());
    }
}
