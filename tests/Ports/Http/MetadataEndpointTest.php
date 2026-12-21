<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Presentation\Http\Mcp\MetadataEndpoint;
use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

final class MetadataEndpointTest extends TestCase
{
    public function testMetadataResponse(): void
    {
        $pipelines = TestContainer::create()->get(Pipelines::class);
        $request = Requests::get('/.well-known/oauth-protected-resource/mcp');
        $result = $pipelines->run(MetadataEndpoint::class, $request);
        self::assertInstanceOf(ResponseInterface::class, $result);
        self::assertSame(200, $result->getStatusCode());
        self::assertSame('application/json', $result->getHeaderLine('Content-Type'));
        $data = Responses::json($result);
        self::assertIsArray($data);
        self::assertSame('https://admin.example.test/mcp', $data['resource']);
        self::assertInstanceOf(NotAccepted::class, $pipelines->run(MetadataEndpoint::class, Requests::get('/other')));
    }
}
