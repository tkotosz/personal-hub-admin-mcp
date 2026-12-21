<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Application\Search\Search;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Presentation\Http\Mcp\ToolHandler;
use App\Presentation\Http\Mcp\Tools;
use App\Tests\TestContainer;
use Mcp\Schema\Content\TextContent;
use Mcp\Server\ClientGateway;
use PHPUnit\Framework\TestCase;
use Turnout\Pipelines;
use Turnout\Testing\StandIn;

final class ToolHandlerTest extends TestCase
{
    public function testTranslatesArgumentsAndProvidesBothResponseFormats(): void
    {
        $search = StandIn::giving(new Reply(['totalCount' => 2]));
        $pipelines = TestContainer::create()->get(Pipelines::class)->with([Search::class => $search]);
        $handler = new ToolHandler(new Tools\Search(), $pipelines, static function (): void {
        });
        $answer = $handler->execute(['query' => 'bike'], self::createStub(ClientGateway::class));
        self::assertEquals(new Input(['query' => 'bike']), $search->received());
        self::assertFalse($answer->isError);
        self::assertSame(['totalCount' => 2], $answer->structuredContent);
        self::assertInstanceOf(TextContent::class, $answer->content[0]);
        self::assertSame('{"totalCount":2}', $answer->content[0]->text);
    }

    public function testRefusalIsAnMcpToolError(): void
    {
        $search = StandIn::giving(new Problem('unavailable', 'Check later.'));
        $pipelines = TestContainer::create()->get(Pipelines::class)->with([Search::class => $search]);
        $handler = new ToolHandler(new Tools\Search(), $pipelines, static function (): void {
        });
        $answer = $handler->execute([], self::createStub(ClientGateway::class));
        self::assertTrue($answer->isError);
        self::assertInstanceOf(TextContent::class, $answer->content[0]);
        self::assertSame('unavailable: Check later.', $answer->content[0]->text);
    }
}
