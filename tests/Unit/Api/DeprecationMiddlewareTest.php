<?php

declare(strict_types=1);

namespace Tests\Unit\Api;

use App\Middleware\DeprecationMiddleware;
use flight\Engine;
use flight\net\Response;
use PHPUnit\Framework\TestCase;

class DeprecationMiddlewareTest extends TestCase
{
    public function testV1AnnouncesItsRemoval(): void
    {
        $response = new Response();
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['response'])->getMock();
        $app->method('response')->willReturn($response);

        (new DeprecationMiddleware($app))->before([]);

        $this->assertSame('true', $response->getHeader('Deprecation'));
        $this->assertSame('Wed, 30 Jun 2027 23:59:59 GMT', $response->getHeader('Sunset'));
        $this->assertSame('</api/v2>; rel="successor-version"', $response->getHeader('Link'));
    }
}
