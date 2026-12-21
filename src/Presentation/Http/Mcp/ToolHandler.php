<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp;

use App\Application\ActivityStatistics\ActivityStatistics;
use App\Application\CompleteReminder\CompleteReminder;
use App\Application\GetAgenda\GetAgenda;
use App\Application\GetContext\GetContext;
use App\Application\GetSpending\GetSpending;
use App\Application\Remember\Remember;
use App\Application\Search\Search;
use App\Application\SetReminder\SetReminder;
use App\Application\SnoozeReminder\SnoozeReminder;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\Metrics;
use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Result\CallToolResult;
use Mcp\Server\ClientGateway;
use Mcp\Server\Handler\ToolHandlerInterface;
use Throwable;
use Turnout\Pipelines;

use function Safe\error_log;
use function Safe\hrtime;
use function Safe\json_encode;

final readonly class ToolHandler implements ToolHandlerInterface
{
    public function __construct(private Tool $tool, private Pipelines $pipelines, private string $correlation)
    {
    }

    /** @param array<string,mixed> $arguments */
    public function execute(array $arguments, ClientGateway $gateway): CallToolResult
    {
        $start = hrtime(true);
        $outcome = 'ok';
        try {
            $result = $this->run(new Input($arguments));
            if ($result instanceof Problem) {
                $outcome = $result->kind;
                return CallToolResult::error([new TextContent($outcome . ': ' . $result->message)]);
            }
            if (!$result instanceof Reply) {
                return $this->failure($outcome);
            }
            $text = json_encode($result->data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return new CallToolResult([new TextContent($text)], structuredContent: $result->data);
        } catch (Throwable) {
            return $this->failure($outcome);
        } finally {
            $ms = (hrtime(true) - $start) / 1000000;
            Metrics::observe($this->tool->name(), $outcome, $ms);
            error_log(json_encode(['correlation' => $this->correlation, 'tool' => $this->tool->name(),
                'outcome' => $outcome, 'duration_ms' => $ms]));
        }
    }

    private function failure(string &$outcome): CallToolResult
    {
        $outcome = $this->tool->readOnly() ? 'unavailable' : 'uncertain';
        return CallToolResult::error([new TextContent($outcome . ': Verify the record in Admin before retrying.')]);
    }

    private function run(Input $input): mixed
    {
        return match ($this->tool->operation()) {
            'Search' => $this->pipelines->run(Search::class, $input),
            'ActivityStatistics' => $this->pipelines->run(ActivityStatistics::class, $input),
            'GetSpending' => $this->pipelines->run(GetSpending::class, $input),
            'GetAgenda' => $this->pipelines->run(GetAgenda::class, $input),
            'SetReminder' => $this->pipelines->run(SetReminder::class, $input),
            'CompleteReminder' => $this->pipelines->run(CompleteReminder::class, $input),
            'SnoozeReminder' => $this->pipelines->run(SnoozeReminder::class, $input),
            'GetContext' => $this->pipelines->run(GetContext::class, $input),
            default => new Problem('unavailable', 'Unknown operation.'),
            'Remember' => $this->pipelines->run(Remember::class, $input),
        };
    }
}
