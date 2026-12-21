<?php

declare(strict_types=1);

namespace App\Presentation\Http\Operations;

use App\Infrastructure\Metrics;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Turnout\Http\Routing\Matched;

final readonly class ReportMetrics
{
    public function __construct(private Metrics $metrics)
    {
    }

    /** @param Matched<array{}> $matched */
    public function __invoke(Matched $matched): ResponseInterface
    {
        return new Response(200, ['Content-Type' => 'text/plain; version=0.0.4'], $this->metrics->render());
    }
}
