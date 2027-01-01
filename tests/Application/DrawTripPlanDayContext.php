<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\DrawTripPlanDay\DrawTripPlanDay;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class DrawTripPlanDayContext implements Context
{
    private const array VERSIONS = ['day 1' => null, 'the first version of day 1' => 0,
        'the second version of day 1' => 1];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the trips service draws days')]
    public function drawsDays(): void
    {
        $this->gateway->answers['DrawTripPlanDay'] = PlanReplies::done('draw the day', ['plan' => PlanReplies::plan()]);
    }

    #[When('/^the owner draws (.*day 1) of "([^"]+)" from "([^"]+)"$/')]
    public function draws(string $what, string $trip, string $file): void
    {
        $this->run(['tripId' => $trip, 'dayNumber' => 1, 'versionIndex' => self::VERSIONS[$what], 'fileId' => $file]);
    }

    #[When('/^the owner draws a day with (.+)$/')]
    public function drawsWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no trip' => ['tripId' => null],
            'no number' => ['dayNumber' => null],
            'no file' => ['fileId' => null],
            'an empty trip' => ['tripId' => ''],
            'the number 61' => ['dayNumber' => 61],
            'the version -1' => ['versionIndex' => -1],
            'an empty file' => ['fileId' => ''],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['tripId' => 'trip/1', 'dayNumber' => 1, 'fileId' => 'file-1']);
    }

    #[Then('the drawn day is shown in short')]
    public function isShown(): void
    {
        Assert::eq($this->last->value, new Reply([
            'trip' => PlanReplies::TRIP_SHOWN, 'day' => PlanReplies::daysShown()[0],
        ]));
    }

    #[Then('/^the trips service was asked to draw (.*day 1) of "([^"]+)" from "([^"]+)"$/')]
    public function wasAsked(string $what, string $trip, string $file): void
    {
        Assert::same($this->gateway->calls, [['DrawTripPlanDay', ['input' => [
            'tripId' => $trip, 'number' => 1, 'version' => self::VERSIONS[$what], 'fileId' => $file,
        ]]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(DrawTripPlanDay::class, new Input($input));
    }
}
