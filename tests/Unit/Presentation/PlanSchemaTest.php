<?php

declare(strict_types=1);

namespace App\Tests\Unit\Presentation;

use App\Application\Shared\Trips\PlanInput;
use App\Presentation\Http\Mcp\Tools\ListTrails;
use App\Presentation\Http\Mcp\Tools\PlanSchema;
use App\Presentation\Http\Mcp\Tools\PlanTrip;
use App\Presentation\Http\Mcp\Tools\ReadTripPlan;
use App\Presentation\Http\Mcp\Tools\SaveTripPlanDay;
use App\Tests\Application\PlanReplies;
use App\Tests\Application\TrailReplies;
use Mcp\Server\Capability\Discovery\SchemaValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** What a day is given in is what it is saved in: an agent gives back what it read. */
final class PlanSchemaTest extends TestCase
{
    public function testADayThatWasReadCanBeSaved(): void
    {
        self::assertSame([], self::mistakes(['day' => PlanReplies::firstDayShown()]));
    }

    public function testNullIsTheSameAsLeftOut(): void
    {
        self::assertSame([], self::mistakes(['day' => ['kind' => 'REST', 'title' => null, 'night' => null]]));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function wrong(): iterable
    {
        yield 'a line' => [['route' => ['distanceMeters' => 5, 'climbMeters' => 0, 'line' => 'abc']]];
        yield 'a time of day in words' => [['versions' => [['name' => 'A', 'times' => [
            ['at' => '7:30', 'what' => 'Off'],
        ]]]]];
        yield 'a picture' => [['sights' => [['name' => 'Lighthouse', 'picture' => 'UklGRg==']]]];
        yield 'a field nobody knows' => [['weather' => 'Sunny']];
    }

    /** @param array<string, mixed> $day */
    #[DataProvider('wrong')]
    public function testWhatADayDoesNotHaveIsRefused(array $day): void
    {
        self::assertNotSame([], self::mistakes(['day' => $day + ['kind' => 'RIDE']]));
    }

    public function testEveryFieldOfThePlanIsSent(): void
    {
        self::assertEqualsCanonicalizing(PlanInput::PLAN_FIELDS, array_keys(PlanSchema::planFields()));
    }

    public function testThePlanThatIsReadIsAsItIsSaid(): void
    {
        $validator = new SchemaValidator();
        $plan = ['plan' => PlanReplies::headShown(), 'trip' => PlanReplies::TRIP_SHOWN];

        self::assertSame([], $validator->validateAgainstJsonSchema(
            ['trip' => PlanReplies::MEASURED, 'timeZone' => 'Europe/Norland', 'days' => PlanReplies::daysShown()]
                + $plan,
            new ReadTripPlan()->outputSchema(),
        ));
        self::assertSame([], $validator->validateAgainstJsonSchema(
            $plan + ['notice' => null],
            new PlanTrip()->outputSchema(),
        ));
    }

    public function testTheTrailsThatAreReadAreAsTheyAreSaid(): void
    {
        $validator = new SchemaValidator();
        $listed = ['trails' => [TrailReplies::riverShown(), TrailReplies::hillsShown()], 'trail' => null];
        $whole = ['trails' => null, 'trail' => TrailReplies::wholeShown()];

        self::assertSame([], $validator->validateAgainstJsonSchema($listed, new ListTrails()->outputSchema()));
        self::assertSame([], $validator->validateAgainstJsonSchema($whole, new ListTrails()->outputSchema()));
    }

    /**
     * @param array<string, mixed> $given
     * @return list<array<string, mixed>>
     */
    private static function mistakes(array $given): array
    {
        return new SchemaValidator()->validateAgainstJsonSchema(
            $given + ['tripId' => 'trip/1', 'dayNumber' => 1, 'version' => 3],
            new SaveTripPlanDay()->inputSchema(),
        );
    }
}
