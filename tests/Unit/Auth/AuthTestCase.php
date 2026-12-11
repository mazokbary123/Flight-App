<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Model\Auth\User;
use App\Utils\Auth;
use App\Utils\AuthCookie;
use App\Utils\Csrf;
use App\Utils\EmailSimule;
use App\Utils\Flash;
use App\Utils\Jwt;
use App\Utils\LiensCompte;
use flight\database\SimplePdo;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;
use Tests\Unit\TestDatabase;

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

    /** @var Flash */
    protected $flash;

    protected LiensCompte $liens;

    protected EmailSimule $emailSimule;

    /** @var string */
    private $sessionDir;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();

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
        $this->flash = new Flash($this->session);
        $this->emailSimule = new EmailSimule($this->fichierEmails(), 'http://localhost:8000/');
        $this->liens = new LiensCompte($this->db, $this->emailSimule);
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

    private function fichierEmails(): string
    {
        return $this->sessionDir . '/emails.log';
    }

    /** Tous les e-mails « envoyés » pendant le test. */
    protected function emails(): string
    {
        return is_file($this->fichierEmails()) ? (string) file_get_contents($this->fichierEmails()) : '';
    }

    /** Le jeton du dernier lien envoyé ('' si aucun). */
    protected function dernierJeton(): string
    {
        preg_match_all('/\?jeton=([0-9a-f]+)/', $this->emails(), $jetons);

        return (string) end($jetons[1]);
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
