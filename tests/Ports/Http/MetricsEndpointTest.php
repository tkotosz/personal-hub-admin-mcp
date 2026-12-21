<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Presentation\Http\Operations\MetricsEndpoint;
use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipelines;
use Turnout\Testing\Requests;

final class MetricsEndpointTest extends TestCase
{
    public function testMetricsResponse(): void
    {
        $pipelines = TestContainer::create()->get(Pipelines::class);
        $request = Requests::get('/metrics');
        $result = $pipelines->run(MetricsEndpoint::class, $request);
        self::assertInstanceOf(ResponseInterface::class, $result);
        self::assertSame(200, $result->getStatusCode());
        self::assertSame('text/plain; version=0.0.4', $result->getHeaderLine('Content-Type'));
        self::assertStringContainsString('admin_mcp_calls_total', (string)$result->getBody());
        self::assertInstanceOf(NotAccepted::class, $pipelines->run(MetricsEndpoint::class, Requests::get('/other')));
    }
}
