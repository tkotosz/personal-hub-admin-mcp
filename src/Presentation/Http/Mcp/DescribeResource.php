<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp;

use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Turnout\Http\Routing\Matched;

use function Safe\json_encode;

final readonly class DescribeResource
{
    public function __construct(private Login $login)
    {
    }

    /** @param Matched<array{}> $matched */
    public function __invoke(Matched $matched): ResponseInterface
    {
        try {
            $metadata = $this->login->guard()->protectedResourceMetadata();
            return new Response(200, ['Content-Type' => 'application/json'], json_encode($metadata));
        } catch (Throwable) {
            return new Response(503);
        }
    }
}
