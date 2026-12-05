<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\DatabaseFactory;
use PHPUnit\Framework\TestCase;

class DatabaseFactoryTest extends TestCase
{
    public function testRelativeSqlitePathStartsFromProjectRoot(): void
    {
        $this->assertSame(
            '/projet' . DIRECTORY_SEPARATOR . 'ecommerce.sqlite',
            DatabaseFactory::resolveSqlitePath('ecommerce.sqlite', '/projet')
        );
    }

    public function testDefaultRootIsTheProjectFolder(): void
    {
        $this->assertSame(
            dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'ecommerce.sqlite',
            DatabaseFactory::resolveSqlitePath('ecommerce.sqlite')
        );
    }

    public function testAbsolutePathsAndMemoryAreKept(): void
    {
        foreach (['/var/data/app.sqlite', 'C:\\data\\app.sqlite', 'D:/data/app.sqlite', '\\\\serveur\\app.sqlite', ':memory:'] as $path) {
            $this->assertSame($path, DatabaseFactory::resolveSqlitePath($path, '/projet'));
        }
    }
}
