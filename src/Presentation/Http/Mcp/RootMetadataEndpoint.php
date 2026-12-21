<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Turnout\Http\Routing\Route;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipeline\Pipeline;

final readonly class RootMetadataEndpoint
{
    /** @return Pipeline<ServerRequestInterface, ResponseInterface, NotAccepted|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'RootMetadata')
            ->pipe(Route::get('/.well-known/oauth-protected-resource'))
            ->pipe(DescribeResource::class);
    }
}
