<?php
declare(strict_types=1);

namespace App;

use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Result\CallToolResult;
use Mcp\Server\ClientGateway;
use Mcp\Server\Handler\ToolHandlerInterface;

final readonly class ToolHandler implements ToolHandlerInterface
{
    public function __construct(private Tool $tool, private Gateway $gateway, private string $correlation) {}

    public function execute(array $arguments, ClientGateway $gateway): CallToolResult
    {
        $start = hrtime(true);
        $outcome = 'ok';
        try {
            $result = $this->tool->run($this->gateway, $arguments);
            $json = json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            return new CallToolResult([new TextContent($json)], structuredContent: $result);
        } catch (ToolError $error) {
            $outcome = $error->kind;
            return CallToolResult::error([new TextContent($outcome.': '.$error->getMessage())]);
        } catch (\Throwable) {
            $outcome = $this->tool->readOnly() ? 'unavailable' : 'uncertain';
            return CallToolResult::error([new TextContent($outcome.': Verify the record in Admin before retrying.')]);
        } finally {
            Metrics::observe($this->tool->name(), $outcome, (hrtime(true)-$start)/1000000);
            error_log(json_encode(['correlation'=>$this->correlation,'tool'=>$this->tool->name(),
                'outcome'=>$outcome,'duration_ms'=>(hrtime(true)-$start)/1000000]));
        }
    }
}
