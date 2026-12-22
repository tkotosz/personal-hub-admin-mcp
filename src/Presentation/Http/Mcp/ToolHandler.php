<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp;

use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Closure;
use Mcp\Schema\Content\ImageContent;
use Mcp\Schema\Content\TextContent;
use Mcp\Schema\Result\CallToolResult;
use Mcp\Server\ClientGateway;
use Mcp\Server\Handler\ToolHandlerInterface;
use stdClass;
use Throwable;
use Turnout\Pipelines;

use function Safe\hrtime;
use function Safe\json_encode;

final readonly class ToolHandler implements ToolHandlerInterface
{
    /** @param Closure(string,string,float):void $observe */
    public function __construct(private Tool $tool, private Pipelines $pipelines, private Closure $observe)
    {
    }

    /** @param array<string,mixed> $arguments */
    public function execute(array $arguments, ClientGateway $gateway): CallToolResult
    {
        $start = hrtime(true);
        $outcome = 'ok';
        try {
            // The tool names its use case by class, so its result type is unknown here: checked below.
            // @phpstan-ignore argument.templateType, argument.templateType
            $result = $this->pipelines->run($this->tool->useCase(), new Input(array_map(self::plain(...), $arguments)));
            if ($result instanceof Problem) {
                $outcome = $result->kind;
                return CallToolResult::error([new TextContent($outcome . ': ' . $result->message)]);
            }
            if (!$result instanceof Reply) {
                return $this->failure($outcome);
            }
            $text = json_encode($result->data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $content = [new TextContent($text)];
            if ($result->picture !== null) {
                $content[] = new ImageContent($result->picture, 'image/webp');
            }
            return new CallToolResult($content, structuredContent: $result->data);
        } catch (Throwable) {
            return $this->failure($outcome);
        } finally {
            $ms = (hrtime(true) - $start) / 1000000;
            ($this->observe)($this->tool->name(), $outcome, $ms);
        }
    }

    /** The SDK gives the objects inside the arguments as stdClass; a use case reads arrays only. */
    private static function plain(mixed $value): mixed
    {
        if ($value instanceof stdClass) {
            $value = get_object_vars($value);
        }

        return is_array($value) ? array_map(self::plain(...), $value) : $value;
    }

    private function failure(string &$outcome): CallToolResult
    {
        $outcome = $this->tool->readOnly() ? 'unavailable' : 'uncertain';
        return CallToolResult::error([new TextContent($outcome . ': Verify the record in Admin before retrying.')]);
    }
}
