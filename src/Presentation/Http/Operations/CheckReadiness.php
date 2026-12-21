<?php

declare(strict_types=1);

namespace App\Presentation\Http\Operations;

use App\Infrastructure\RegisteredGateway;
use App\Presentation\Http\Mcp\Catalog;
use App\Presentation\Http\Mcp\Login;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Turnout\Http\Routing\Matched;

final readonly class CheckReadiness
{
    public function __construct(private Login $login, private Catalog $catalog, private RegisteredGateway $gateway)
    {
    }

    /** @param Matched<array{}> $matched */
    public function __invoke(Matched $matched): ResponseInterface
    {
        try {
            $this->login->guard();
            $this->catalog->enabled();
            return $this->gateway->configured() ? new Response(200, [], 'ready') : new Response(503);
        } catch (Throwable) {
            return new Response(503);
        }
    }
}
