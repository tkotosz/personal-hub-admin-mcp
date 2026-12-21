<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Presentation\Http\Mcp\McpEndpoint;
use App\Presentation\Http\Mcp\MetadataEndpoint;
use App\Presentation\Http\Mcp\RootMetadataEndpoint;
use App\Presentation\Http\Operations\HealthEndpoint;
use App\Presentation\Http\Operations\MetricsEndpoint;
use App\Presentation\Http\Operations\ReadyEndpoint;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Application;
use Turnout\Http\NoSuchRoute;
use Turnout\Http\ServerError;
use Turnout\Pipeline\Pipeline;

/**
 * The whole application over HTTP: its endpoints (the first whose route takes the request answers
 * it; each runs a use case and answers every error its steps give), then what is left: a request
 * no route takes (404), and an exception (500).
 */
final readonly class Api implements Application
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, never> */
    public function pipeline(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Admin MCP')
            ->pipe(Pipeline::choose(
                HealthEndpoint::class,
                MetricsEndpoint::class,
                ReadyEndpoint::class,
                MetadataEndpoint::class,
                RootMetadataEndpoint::class,
                McpEndpoint::class,
            ))
            ->pipeError(NoSuchRoute::class)
            ->pipeError(ServerError::class);
    }
}
