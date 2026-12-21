<?php
declare(strict_types=1);

namespace App;

use Psr\Http\Message\ServerRequestInterface;
use Turnout\Application;
use Turnout\Pipeline\Pipeline;
use Turnout\Http\ServerError;

final class Api implements Application
{
    public function pipeline(): Pipeline
    {
        return Pipeline::for(ServerRequestInterface::class, 'Admin MCP')
            ->pipe(Endpoint::class)
            ->pipeError(ServerError::class);
    }
}
