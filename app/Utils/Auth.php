<?php

declare(strict_types=1);

namespace App\Utils;

use App\Model\Auth\LoginAttempt;
use App\Model\Auth\User;
use App\Model\Boutique\JournalAction;
use flight\database\SimplePdo;

/**
 * Utilisateur courant + connexion / déconnexion, avec un JWT.
 *
 * Connexion : on signe un JWT {"sub": id, "email": ..., "exp": ...} et on le
 * dépose dans le cookie HttpOnly « auth_token ». Rien n'est écrit en base.
 * À chaque requête : on relit le cookie, on vérifie la signature et l'expiration,
 * puis on charge l'utilisateur « sub ».
 * Déconnexion : on efface le cookie.
 */
class Auth
{
    public const RESULT_OK = 'ok';
    public const RESULT_INVALID = 'invalid';
    public const RESULT_BLOCKED = 'blocked';

    /** Durée de validité du JWT : 8 heures après la connexion. */
    public const TTL = 8 * 60 * 60;

    /** @var SimplePdo */
    private $db;

    /** @var Jwt */
    private $jwt;

    /** @var AuthCookie */
    private $cookie;

    /** @var Csrf */
    private $csrf;

    /** @var User|null|false false = pas encore chargé pour cette requête */
    private $current = false;

    public function __construct(SimplePdo $db, Jwt $jwt, AuthCookie $cookie, Csrf $csrf)
    {
        $this->db = $db;
        $this->jwt = $jwt;
        $this->cookie = $cookie;
        $this->csrf = $csrf;
    }

    /**
     * Vérifie la limite de tentatives, puis les identifiants, puis connecte.
     * Retourne une constante RESULT_* (jamais « e-mail inconnu »).
     */
    public function attempt(string $email, string $password, string $ip): string
    {
        $resultat = $this->verifier($email, $password, $ip, true);
        if (!$resultat instanceof User) {
            return $resultat;
        }

        $this->login($resultat);

        return self::RESULT_OK;
    }

    // API (curl -u email:mot_de_passe) : connecté pour cette requête seulement, sans cookie.
    // Mêmes protections que le formulaire : blocage après 5 échecs, échec noté dans le journal.
    public function connecterPourLaRequete(string $email, string $password, string $ip): string
    {
        $resultat = $this->verifier($email, $password, $ip, false);
        if (!$resultat instanceof User) {
            return $resultat;
        }

        $this->current = $resultat;

        return self::RESULT_OK;
    }

    private function verifier(string $email, string $password, string $ip, bool $noterReussite): User|string
    {
        if ((new LoginAttempt($this->db))->isBlocked($email, $ip)) {
            return self::RESULT_BLOCKED;
        }

        $user = new User($this->db);
        $success = $user->authenticate($email, $password);
        if (!$success || $noterReussite) {
            (new LoginAttempt($this->db))->record($email, $ip, $success);
        }

        if (!$success) {
            (new JournalAction($this->db))->connexionEchouee($email, $ip);
            return self::RESULT_INVALID;
        }

        return $user;
    }

    public function login(User $user): void
    {
        $now = time();
        $token = $this->jwt->encode(['sub' => (int) $user->id, 'email' => $user->email], self::TTL, $now);
        $this->cookie->set($token, $now + self::TTL);
        $this->csrf->rotate();
        $this->current = $user;
    }

    public function logout(): void
    {
        $this->cookie->clear();
        $this->csrf->rotate();
        $this->current = null;
    }

    public function user(): ?User
    {
        if ($this->current !== false) {
            return $this->current;
        }

        $this->current = null;
        $token = $this->cookie->get();
        if ($token === null) {
            return null;
        }

        // Signature fausse, jeton modifié ou expiré => null
        $claims = $this->jwt->decode($token);
        $user = new User($this->db);
        if ($claims === null || !is_int($claims['sub'] ?? null) || !$user->findById($claims['sub'])) {
            $this->cookie->clear();
            return null;
        }

        $this->current = $user;

        return $user;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }
}
