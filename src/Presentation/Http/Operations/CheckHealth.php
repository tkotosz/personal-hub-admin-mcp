<?php

declare(strict_types=1);

namespace App\Presentation\Http\Operations;

use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Turnout\Http\Routing\Matched;

final readonly class CheckHealth
{
    /** @param Matched<array{}> $matched */
    public function __invoke(Matched $matched): ResponseInterface
    {
        return new Response(200, [], 'ok');
    }
}
