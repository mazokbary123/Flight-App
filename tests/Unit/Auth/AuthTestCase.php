<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Model\Auth\User;
use App\Utils\Auth;
use App\Utils\AuthCookie;
use App\Utils\Csrf;
use App\Utils\Jwt;
use flight\database\SimplePdo;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

/**
 * Base des tests d'authentification : SQLite en mémoire (vraie migration),
 * flight\Session en mode test (jeton CSRF) et cookie JWT simulé.
 */
abstract class AuthTestCase extends TestCase
{
    protected const SECRET = 'test-secret-0123456789abcdef0123456789';

    /** @var SimplePdo */
    protected $db;

    /** @var Session */
    protected $session;

    /** @var Csrf */
    protected $csrf;

    /** @var Jwt */
    protected $jwt;

    /** @var FakeAuthCookie */
    protected $cookie;

    /** @var Auth */
    protected $auth;

    /** @var string */
    private $sessionDir;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $sql = (string) file_get_contents(dirname(__DIR__, 3) . '/migrations/20261205193000_create_auth_tables.sql');
        $this->db->exec($sql);

        $this->sessionDir = sys_get_temp_dir() . '/flight_auth_test_' . uniqid('', true);
        $this->session = new Session([
            'test_mode' => true,
            'auto_commit' => false,
            'save_path' => $this->sessionDir,
        ]);
        $this->csrf = new Csrf($this->session);
        $this->jwt = new Jwt(self::SECRET);
        $this->cookie = new FakeAuthCookie(new Collection(), false);
        $this->auth = new Auth($this->db, $this->jwt, $this->cookie, $this->csrf);
    }

    protected function tearDown(): void
    {
        $files = glob($this->sessionDir . '/*');
        if ($files !== false) {
            foreach ($files as $file) {
                unlink($file);
            }
        }
        if (is_dir($this->sessionDir)) {
            rmdir($this->sessionDir);
        }
    }

    protected function createUser(string $email = 'alice@example.com', string $password = 'secret-123'): User
    {
        return (new User($this->db))->register($email, $password);
    }

    /** Requête suivante : le navigateur renvoie le cookie $token (ou aucun). */
    protected function nextRequestAuth(?string $token): Auth
    {
        $cookies = new Collection($token === null ? [] : [AuthCookie::NAME => $token]);

        return new Auth($this->db, $this->jwt, new FakeAuthCookie($cookies, false), $this->csrf);
    }
}
