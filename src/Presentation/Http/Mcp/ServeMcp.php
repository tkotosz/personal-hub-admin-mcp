<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp;

use App\Domain\Caller;
use App\Infrastructure\Auth\AuthenticationFailed;
use App\Infrastructure\Correlation;
use App\Infrastructure\Events\ToolCalls;
use App\Infrastructure\Metrics;
use Mcp\Schema\Tool;
use Mcp\Schema\ToolAnnotations;
use Mcp\Server\Server;
use Mcp\Server\Transport\Http\Middleware\CorsMiddleware;
use Mcp\Server\Transport\Http\Middleware\DnsRebindingProtectionMiddleware;
use Mcp\Server\Transport\StreamableHttpTransport;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Throwable;
use Turnout\Http\Routing\Matched;
use Turnout\Pipelines;

use function Safe\error_log;
use function Safe\json_encode;

final readonly class ServeMcp
{
    public function __construct(
        private Login $login,
        private Caller $caller,
        private Catalog $catalog,
        private Pipelines $pipelines,
        private Correlation $correlation,
        private Metrics $metrics,
        private ToolCalls $toolCalls,
    ) {
    }

    /** @param Matched<array{}> $matched */
    public function __invoke(Matched $matched): ResponseInterface
    {
        $request = $matched->request;
        try {
            $guard = $this->login->guard();
            $origin = $request->hasHeader('Origin') ? $request->getHeaderLine('Origin') : null;
            try {
                $principal = $guard->authenticate($request->getHeaderLine('Authorization'), $origin);
                $this->caller->signIn($principal->agent);
            } catch (AuthenticationFailed $e) {
                if ($e->getMessage() === 'Untrusted origin.') {
                    return new Response(403);
                }
                return new Response(401, ['WWW-Authenticate' => $guard->challenge(), 'Cache-Control' => 'no-store']);
            }
            if ($request->getBody()->getSize() > 65536) {
                return new Response(413);
            }
            $tools = $this->catalog->enabled();
            $builder = Server::builder()->setServerInfo('hub-admin', '0.37.0')
                ->setInstructions(Instructions::about(array_keys($tools)));
            foreach ($tools as $tool) {
                $builder->add(new Tool(
                    $tool->name(),
                    null,
                    $tool->inputSchema(),
                    $tool->description(),
                    new ToolAnnotations(
                        readOnlyHint: $tool->readOnly(),
                        destructiveHint: $tool->destructive(),
                        idempotentHint: $tool->idempotent(),
                        openWorldHint: false,
                    ),
                    meta: $tool instanceof AsksEveryTime ? AsksEveryTime::META : null,
                    outputSchema: $tool->outputSchema(),
                ), new ToolHandler($tool, $this->pipelines, $this->observe(...)));
            }
            $factory = new Psr17Factory();
            $transport = new StreamableHttpTransport(
                $request,
                $factory,
                $factory,
                // the SDK's defaults allow only localhost and no origin: give them this server's host and origins
                middleware: [
                    new CorsMiddleware($guard->trustedOrigins()),
                    new DnsRebindingProtectionMiddleware([$guard->resourceHost()], $guard->trustedOrigins()),
                ],
            );
            $response = $builder->build()->run($transport);
            return $response->withHeader('X-Correlation-Id', $this->correlation->id)
                ->withHeader('Cache-Control', 'no-store');
        } catch (Throwable $e) {
            error_log('MCP request ' . $this->correlation->id . ' failed: ' . $e::class);
            return new Response(503);
        }
    }

    private function observe(string $tool, string $outcome, float $ms): void
    {
        $this->metrics->observe($tool, $outcome, $ms);
        error_log(json_encode(['correlation' => $this->correlation->id,
            'agent' => $this->caller->agent()->value, 'tool' => $tool, 'outcome' => $outcome, 'duration_ms' => $ms]));
        $this->toolCalls->announce($tool, $outcome);
    }
}
