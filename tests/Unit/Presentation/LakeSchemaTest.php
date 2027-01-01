<?php

declare(strict_types=1);

namespace App\Tests\Unit\Presentation;

use App\Presentation\Http\Mcp\Tool;
use App\Presentation\Http\Mcp\Tools\AddLap;
use App\Presentation\Http\Mcp\Tools\ChangeLap;
use App\Presentation\Http\Mcp\Tools\ListLakes;
use App\Presentation\Http\Mcp\Tools\SaveLake;
use App\Tests\Application\LakeReplies;
use Mcp\Server\Capability\Discovery\SchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** What the tools for lakes give is what they say they give, and what they take is what they check. */
final class LakeSchemaTest extends TestCase
{
    /** @return iterable<string, array{Tool, array<string, mixed>}> */
    public static function answers(): iterable
    {
        $lake = ['lake' => LakeReplies::wholeShown()];

        yield 'all lakes' => [new ListLakes(), ['list' => LakeReplies::listedShown(), 'lake' => null]];
        yield 'one lake' => [new ListLakes(), ['list' => null] + $lake];
        yield 'a saved lake' => [new SaveLake(), $lake];
        yield 'an added lap' => [new AddLap(), $lake];
        yield 'a changed lap' => [new ChangeLap(), $lake];
    }

    /** @param array<string, mixed> $answer */
    #[DataProvider('answers')]
    public function testAnAnswerIsAsItIsSaid(Tool $tool, array $answer): void
    {
        self::assertSame([], self::mistakes($answer, $tool->outputSchema()));
    }

    /** @return iterable<string, array{Tool, array<string, mixed>, bool}> */
    public static function inputs(): iterable
    {
        $lap = ['lakeId' => 'lake/1', 'lapId' => 'lap-1'];

        yield 'a line taken away' => [new SaveLake(), ['lakeId' => 'lake/1', 'text' => null], true];
        yield 'a loop of nothing' => [new SaveLake(), ['loopMeters' => 0], false];
        yield 'an outline as text' => [new SaveLake(), ['lakeId' => 'lake/1', 'outline' => ['abc']], false];
        yield 'a title and a reason taken away' => [
            new ChangeLap(), $lap + ['title' => null, 'notFastestBecause' => null], true,
        ];
        yield 'photos of a lap' => [new ChangeLap(), $lap + ['photoIds' => ['photo-1']], false];
        yield 'two rides' => [new AddLap(), ['lakeId' => 'lake/1', 'activityIds' => ['ride-1', 'ride-2']], true];
        yield 'no ride' => [new AddLap(), ['lakeId' => 'lake/1', 'activityIds' => []], false];
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('inputs')]
    public function testAnInputIsTakenOrNot(Tool $tool, array $input, bool $isTaken): void
    {
        self::assertSame($isTaken, self::mistakes($input, $tool->inputSchema()) === []);
    }

    /**
     * @param array<string, mixed> $value
     * @param array<string, mixed> $schema
     * @return list<array<string, mixed>>
     */
    private static function mistakes(array $value, array $schema): array
    {
        return new SchemaValidator()->validateAgainstJsonSchema($value, $schema);
    }
}
