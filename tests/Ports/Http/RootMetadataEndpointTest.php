<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Presentation\Http\Mcp\RootMetadataEndpoint;
use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

final class RootMetadataEndpointTest extends TestCase
{
    public function testRootMetadataResponse(): void
    {
        $pipelines = TestContainer::create()->get(Pipelines::class);
        $request = Requests::get('/.well-known/oauth-protected-resource');
        $result = $pipelines->run(RootMetadataEndpoint::class, $request);
        self::assertInstanceOf(ResponseInterface::class, $result);
        self::assertSame(200, $result->getStatusCode());
        $data = Responses::json($result);
        self::assertIsArray($data);
        self::assertSame(['https://issuer.example.test'], $data['authorization_servers']);
        self::assertInstanceOf(
            NotAccepted::class,
            $pipelines->run(RootMetadataEndpoint::class, Requests::get('/other'))
        );
    }
}
