<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Presentation\Http\Operations\ReadyEndpoint;
use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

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
}
