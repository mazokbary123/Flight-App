<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Utils\Jwt;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class JwtTest extends TestCase
{
    private const SECRET = 'test-secret-0123456789abcdef0123456789';

    public function testEncodeThenDecodeReturnsClaims(): void
    {
        $jwt = new Jwt(self::SECRET);
        $token = $jwt->encode(['sub' => 1, 'email' => 'alice@example.com'], 3600, 1000);

        $this->assertSame(2, substr_count($token, '.'), 'en-tête.contenu.signature');
        $this->assertSame(
            ['sub' => 1, 'email' => 'alice@example.com', 'iat' => 1000, 'exp' => 4600],
            $jwt->decode($token, 1001)
        );
    }

    public function testExpiredTokenIsRejected(): void
    {
        $jwt = new Jwt(self::SECRET);
        $token = $jwt->encode(['sub' => 1], 3600, 1000);

        $this->assertNull($jwt->decode($token, 4600));
    }

    public function testModifiedPayloadIsRejected(): void
    {
        $jwt = new Jwt(self::SECRET);
        [$header, , $signature] = explode('.', $jwt->encode(['sub' => 1], 3600));
        $forged = rtrim(strtr(base64_encode((string) json_encode(['sub' => 2, 'exp' => time() + 3600])), '+/', '-_'), '=');

        $this->assertNull($jwt->decode($header . '.' . $forged . '.' . $signature));
    }

    public function testTokenSignedWithAnotherSecretIsRejected(): void
    {
        $token = (new Jwt(str_repeat('x', 32)))->encode(['sub' => 1], 3600);

        $this->assertNull((new Jwt(self::SECRET))->decode($token));
    }

    public function testAlgNoneIsRejected(): void
    {
        $b64 = static function (string $json): string {
            return rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
        };
        $token = $b64('{"alg":"none","typ":"JWT"}') . '.' . $b64('{"sub":1,"exp":' . (time() + 3600) . '}') . '.';

        $this->assertNull((new Jwt(self::SECRET))->decode($token));
    }

    public function testGarbageIsRejected(): void
    {
        $jwt = new Jwt(self::SECRET);

        $this->assertNull($jwt->decode(''));
        $this->assertNull($jwt->decode('abc'));
        $this->assertNull($jwt->decode('a.b.c'));
    }

    public function testShortSecretIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Jwt('too-short');
    }
}
