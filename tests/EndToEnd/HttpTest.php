<?php

declare(strict_types=1);

namespace App\Tests\EndToEnd;

use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Turnout\Kernel;
use Turnout\Testing\Requests;

final class HttpTest extends TestCase
{
    public function testRoutingAndDiscovery(): void
    {
        $kernel = Kernel::boot(dirname(__DIR__, 2), TestContainer::services());
        self::assertSame(404, $kernel->handle(Requests::get('/missing'))->getStatusCode());
        $unsupported = $kernel->handle(Requests::get('/mcp'));
        self::assertSame(405, $unsupported->getStatusCode());
        self::assertSame('POST', $unsupported->getHeaderLine('Allow'));
        $denied = $kernel->handle(Requests::json('/mcp', ['method' => 'tools/list']));
        self::assertSame(401, $denied->getStatusCode());
        self::assertSame('no-store', $denied->getHeaderLine('Cache-Control'));
        self::assertSame('', (string)$denied->getBody());
        $request = Requests::json('/mcp', [])->withHeader('Origin', 'https://untrusted.example');
        self::assertSame(403, $kernel->handle($request)->getStatusCode());
    }
}
