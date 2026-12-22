<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Application\GetPhoto\GetPhoto;
use App\Application\Search\Search;
use App\Application\SetReminder\SetReminder;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Presentation\Http\Mcp\ToolHandler;
use App\Presentation\Http\Mcp\Tools;
use App\Tests\TestContainer;
use Mcp\Schema\Content\ImageContent;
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
        self::assertCount(1, $answer->content);
    }

    public function testAPictureIsShownBesideTheData(): void
    {
        $pipelines = TestContainer::create()->get(Pipelines::class)
            ->with([GetPhoto::class => StandIn::giving(new Reply(['photo' => ['id' => 'photo-1']], 'UklGRg=='))]);
        $handler = new ToolHandler(new Tools\GetPhoto(), $pipelines, static function (): void {
        });
        $answer = $handler->execute(['photoId' => 'photo-1'], self::createStub(ClientGateway::class));

        self::assertSame(['photo' => ['id' => 'photo-1']], $answer->structuredContent);
        self::assertCount(2, $answer->content);
        self::assertInstanceOf(TextContent::class, $answer->content[0]);
        self::assertInstanceOf(ImageContent::class, $answer->content[1]);
        self::assertSame('UklGRg==', $answer->content[1]->data);
        self::assertSame('image/webp', $answer->content[1]->mimeType);
    }

    public function testTheObjectsInsideTheArgumentsAreGivenAsArrays(): void
    {
        $search = StandIn::giving(new Reply([]));
        $pipelines = TestContainer::create()->get(Pipelines::class)->with([Search::class => $search]);
        $handler = new ToolHandler(new Tools\Search(), $pipelines, static function (): void {
        });
        $handler->execute(
            ['one' => (object) ['deep' => (object) ['n' => 1.5]], 'many' => [(object) ['ok' => true], 'text', null]],
            self::createStub(ClientGateway::class),
        );

        self::assertEquals(
            new Input(['one' => ['deep' => ['n' => 1.5]], 'many' => [['ok' => true], 'text', null]]),
            $search->received(),
        );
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

    public function testEveryCallIsObservedWithItsOutcomeAndMilliseconds(): void
    {
        $observed = [];
        $observe = static function (string $tool, string $outcome, float $ms) use (&$observed): void {
            $observed[] = [$tool, $outcome, $ms];
        };
        $pipelines = TestContainer::create()->get(Pipelines::class)->with([
            Search::class => StandIn::giving(new Reply(['path' => '/items/ü'])),
            SetReminder::class => StandIn::giving(new Problem('conflict', 'Changed meanwhile.')),
        ]);
        $answer = new ToolHandler(new Tools\Search(), $pipelines, $observe)
            ->execute(['query' => 'bike'], self::createStub(ClientGateway::class));
        new ToolHandler(new Tools\SetReminder(), $pipelines, $observe)
            ->execute([], self::createStub(ClientGateway::class));

        self::assertInstanceOf(TextContent::class, $answer->content[0]);
        self::assertSame('{"path":"/items/ü"}', $answer->content[0]->text);
        self::assertSame(['search', 'ok'], array_slice($observed[0], 0, 2));
        self::assertSame(['set_reminder', 'conflict'], array_slice($observed[1], 0, 2));
        foreach ($observed as [, , $ms]) {
            self::assertGreaterThanOrEqual(0, $ms);
            self::assertLessThan(1000, $ms);
        }
    }

    public function testAnUnexpectedResultIsUncertainForAWriteAndUnavailableForARead(): void
    {
        $outcomes = [];
        $observe = static function (string $tool, string $outcome) use (&$outcomes): void {
            $outcomes[$tool] = $outcome;
        };
        $failing = StandIn::giving('neither a reply nor a problem');
        $pipelines = TestContainer::create()->get(Pipelines::class)
            ->with([Search::class => $failing, SetReminder::class => $failing]);
        $read = new ToolHandler(new Tools\Search(), $pipelines, $observe)
            ->execute([], self::createStub(ClientGateway::class));
        $write = new ToolHandler(new Tools\SetReminder(), $pipelines, $observe)
            ->execute([], self::createStub(ClientGateway::class));

        self::assertTrue($read->isError);
        self::assertInstanceOf(TextContent::class, $read->content[0]);
        self::assertSame('unavailable: Verify the record in Admin before retrying.', $read->content[0]->text);
        self::assertInstanceOf(TextContent::class, $write->content[0]);
        self::assertSame('uncertain: Verify the record in Admin before retrying.', $write->content[0]->text);
        self::assertSame(['search' => 'unavailable', 'set_reminder' => 'uncertain'], $outcomes);
    }
}
