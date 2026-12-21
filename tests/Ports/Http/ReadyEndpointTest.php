<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Presentation\Http\Mcp\Login;
use App\Presentation\Http\Operations\ReadyEndpoint;
use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Tkotosz\Container\Container;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipelines;
use Turnout\Testing\Requests;

final class ReadyEndpointTest extends TestCase
{
    public function testReadyResponse(): void
    {
        $pipelines = TestContainer::create()->get(Pipelines::class);
        $request = Requests::get('/ready');
        $result = $pipelines->run(ReadyEndpoint::class, $request);
        self::assertInstanceOf(ResponseInterface::class, $result);
        self::assertSame(503, $result->getStatusCode());

        self::assertInstanceOf(NotAccepted::class, $pipelines->run(ReadyEndpoint::class, Requests::get('/other')));
    }

    public function testReadyWithLoginManifestAndGatewayConfigured(): void
    {
        $pipelines = self::configured()->get(Pipelines::class);
        $result = $pipelines->run(ReadyEndpoint::class, Requests::get('/ready'));
        self::assertInstanceOf(ResponseInterface::class, $result);
        self::assertSame(200, $result->getStatusCode());
        self::assertSame('ready', (string)$result->getBody());
    }

    public function testNotReadyWhenTheLoginCannotBeSetUp(): void
    {
        $login = new Login(static fn() => throw new RuntimeException('No issuer configured.'));
        $pipelines = self::configured([Login::class => $login])->get(Pipelines::class);
        $result = $pipelines->run(ReadyEndpoint::class, Requests::get('/ready'));
        self::assertInstanceOf(ResponseInterface::class, $result);
        self::assertSame(503, $result->getStatusCode());
    }

    /** @param array<string, object> $overrides */
    private static function configured(array $overrides = []): Container
    {
        $_SERVER['GATEWAY_URL'] = 'http://gateway-admin/internal/admin-mcp/graphql';
        $_SERVER['GATEWAY_SECRET'] = str_repeat('s', 64);
        return TestContainer::create($overrides);
    }

    protected function tearDown(): void
    {
        unset($_SERVER['GATEWAY_URL'], $_SERVER['GATEWAY_SECRET']);
    }
}
