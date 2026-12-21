<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Presentation\Http\Mcp\McpEndpoint;
use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

final class McpEndpointTest extends TestCase
{
    public function testMcpResponse(): void
    {
        $pipelines = TestContainer::create()->get(Pipelines::class);
        $request = Requests::json('/mcp', ['method' => 'tools/list']);
        $result = $pipelines->run(McpEndpoint::class, $request);
        self::assertInstanceOf(ResponseInterface::class, $result);
        self::assertSame(401, $result->getStatusCode());
        self::assertStringContainsString('resource_metadata=', $result->getHeaderLine('WWW-Authenticate'));
        self::assertInstanceOf(NotAccepted::class, $pipelines->run(McpEndpoint::class, Requests::get('/other')));
    }
}
