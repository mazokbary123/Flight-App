<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Model\Auth\LoginAttempt;
use App\Utils\Auth;
use App\Utils\AuthValidator;
use App\Utils\Jwt;

class AuthServiceTest extends AuthTestCase
{
    public function testAttemptLogsInWithValidCredentials(): void
    {
        $this->createUser();

        $this->assertSame(Auth::RESULT_OK, $this->auth->attempt('alice@example.com', 'secret-123', '10.0.0.1'));
        $this->assertTrue($this->auth->check());

        // Requête suivante : le navigateur renvoie le JWT reçu dans le cookie
        $user = $this->nextRequestAuth($this->cookie->browserValue)->user();
        $this->assertNotNull($user);
        $this->assertSame('alice@example.com', $user->email);
    }

    public function testLoginPutsSignedJwtInCookieForEightHours(): void
    {
        $user = $this->createUser();
        $this->auth->login($user);

        $token = $this->cookie->browserValue;
        $this->assertIsString($token);
        $claims = $this->jwt->decode($token);
        $this->assertNotNull($claims);
        $this->assertSame((int) $user->id, $claims['sub']);
        $this->assertSame('alice@example.com', $claims['email']);
        $this->assertSame(8 * 60 * 60, $claims['exp'] - $claims['iat']);
        $this->assertSame($claims['exp'], $this->cookie->expiresAt);
    }

    public function testWrongPasswordAndUnknownEmailGiveSameResult(): void
    {
        $this->createUser();

        $this->assertSame(Auth::RESULT_INVALID, $this->auth->attempt('alice@example.com', 'nope', '10.0.0.1'));
        $this->assertSame(Auth::RESULT_INVALID, $this->auth->attempt('ghost@example.com', 'nope', '10.0.0.1'));
        $this->assertFalse($this->auth->check());
        $this->assertNull($this->cookie->browserValue);
    }

    public function testBlockedAfterTooManyFailuresEvenWithGoodPassword(): void
    {
        $this->createUser();
        for ($i = 0; $i < LoginAttempt::MAX_FAILURES_PER_EMAIL; $i++) {
            $this->auth->attempt('alice@example.com', 'nope', '10.0.0.1');
        }

        $this->assertSame(Auth::RESULT_BLOCKED, $this->auth->attempt('alice@example.com', 'secret-123', '10.0.0.1'));
        $this->assertFalse($this->auth->check());
    }

    public function testLogoutClearsCookie(): void
    {
        $this->auth->login($this->createUser());

        $this->auth->logout();

        $this->assertFalse($this->auth->check());
        $this->assertNull($this->cookie->browserValue);
        $this->assertNull($this->nextRequestAuth($this->cookie->browserValue)->user());
    }

    public function testNoCookieMeansGuest(): void
    {
        $this->assertNull($this->nextRequestAuth(null)->user());
    }

    public function testForgedOrExpiredJwtIsRejected(): void
    {
        $user = $this->createUser();

        $this->assertNull($this->nextRequestAuth('not-a-jwt')->user());
        $expired = $this->jwt->encode(['sub' => (int) $user->id], -10);
        $this->assertNull($this->nextRequestAuth($expired)->user());
        $otherKey = (new Jwt(str_repeat('k', 32)))->encode(['sub' => (int) $user->id], 3600);
        $this->assertNull($this->nextRequestAuth($otherKey)->user());
    }

    public function testJwtOfDeletedUserIsRejected(): void
    {
        $token = $this->jwt->encode(['sub' => 999], 3600);

        $this->assertNull($this->nextRequestAuth($token)->user());
    }

    public function testLoginRotatesCsrfToken(): void
    {
        $before = $this->csrf->token();
        $this->auth->login($this->createUser());

        $this->assertNotSame($before, $this->csrf->token());
    }

    public function testCsrfValidation(): void
    {
        $token = $this->csrf->token();

        $this->assertTrue($this->csrf->isValid($token));
        $this->assertFalse($this->csrf->isValid('forged'));
        $this->assertFalse($this->csrf->isValid(null));
        $this->assertFalse($this->csrf->isValid(['array']));
    }

    public function testValidator(): void
    {
        $this->assertSame([], AuthValidator::email('a@b.co'));
        $this->assertArrayHasKey('email', AuthValidator::email(''));
        $this->assertArrayHasKey('email', AuthValidator::email('not-an-email'));

        $this->assertSame([], AuthValidator::newPassword('long-enough', 'long-enough'));
        $this->assertArrayHasKey('password', AuthValidator::newPassword('short', 'short'));
        $this->assertArrayHasKey('password', AuthValidator::newPassword(str_repeat('a', 73), str_repeat('a', 73)));
        $this->assertArrayHasKey('password_confirmation', AuthValidator::newPassword('long-enough', 'different'));
    }
}
