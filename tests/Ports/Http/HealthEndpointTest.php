<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Presentation\Http\Operations\HealthEndpoint;
use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

final class HealthEndpointTest extends TestCase
{
    public function testHealthResponse(): void
    {
        $pipelines = TestContainer::create()->get(Pipelines::class);
        $request = Requests::get('/health');
        $result = $pipelines->run(HealthEndpoint::class, $request);
        self::assertInstanceOf(ResponseInterface::class, $result);
        self::assertSame(200, $result->getStatusCode());
        self::assertSame('ok', (string)$result->getBody());
        self::assertInstanceOf(NotAccepted::class, $pipelines->run(HealthEndpoint::class, Requests::get('/other')));
    }
}
