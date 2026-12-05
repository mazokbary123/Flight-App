<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Model\Auth\LoginAttempt;
use App\Model\Auth\User;
use App\Utils\Token;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Modèles d'authentification (besoin 1) sur une base SQLite en mémoire
 * construite à partir de la vraie migration.
 */
class AuthModelsTest extends TestCase
{
    /** @var PDO */
    private $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $sql = (string) file_get_contents(dirname(__DIR__, 3) . '/migrations/20261205193000_create_auth_tables.sql');
        $this->pdo->exec($sql);
    }

    private function createUser(string $email = 'Alice@Example.com', string $password = 'secret-123'): User
    {
        return (new User($this->pdo))->register($email, $password);
    }

    public function testPasswordIsHashedAndEmailNormalized(): void
    {
        $user = $this->createUser();

        $this->assertSame('alice@example.com', $user->email);
        $this->assertNotSame('secret-123', $user->mot_de_passe_hash);
        $this->assertTrue(password_verify('secret-123', $user->mot_de_passe_hash));
    }

    public function testAuthenticateIsGeneric(): void
    {
        $this->createUser();

        $this->assertTrue((new User($this->pdo))->authenticate(' ALICE@example.com ', 'secret-123'));
        $this->assertFalse((new User($this->pdo))->authenticate('alice@example.com', 'wrong'));
        $this->assertFalse((new User($this->pdo))->authenticate('unknown@example.com', 'secret-123'));
    }

    public function testChangePasswordReplacesHash(): void
    {
        $user = $this->createUser();
        $user->changePassword('brand-new-1');

        $this->assertTrue((new User($this->pdo))->authenticate('alice@example.com', 'brand-new-1'));
        $this->assertFalse((new User($this->pdo))->authenticate('alice@example.com', 'secret-123'));
    }

    public function testLoginAttemptsBlockAfterTooManyFailures(): void
    {
        for ($i = 0; $i < LoginAttempt::MAX_FAILURES_PER_EMAIL - 1; $i++) {
            (new LoginAttempt($this->pdo))->record('bob@example.com', '10.0.0.1', false);
        }
        $this->assertFalse((new LoginAttempt($this->pdo))->isBlocked('bob@example.com', '10.0.0.1'));

        (new LoginAttempt($this->pdo))->record('BOB@example.com', '10.0.0.1', false);
        $this->assertTrue((new LoginAttempt($this->pdo))->isBlocked('bob@example.com', '10.0.0.1'));
        $this->assertFalse((new LoginAttempt($this->pdo))->isBlocked('other@example.com', '10.0.0.2'));
    }

    public function testTokenHelper(): void
    {
        $this->assertNotSame(Token::generate(), Token::generate());
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', Token::now());
    }
}
