<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SaveTripPlanDay\SaveTripPlanDay;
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

final readonly class SaveTripPlanDayContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the trips service saves days')]
    public function savesDays(): void
    {
        $this->gateway->answers['SaveTripPlanDay'] = PlanReplies::done('save the day', ['plan' => PlanReplies::plan()]);
    }

    #[Given('the trips service finds two things wrong in the day')]
    public function findsTwo(): void
    {
        $this->gateway->answers['SaveTripPlanDay'] = new Reply(['saveTripPlanDay' => ['plan' => null, 'userErrors' => [
            ['path' => ['input', 'day', 'kind'], 'code' => 'INVALID', 'message' => 'Not one.'],
            ['path' => ['input', 'day', 'versions', '0', 'name'], 'code' => 'MISSING', 'message' => 'This is needed.'],
        ]]]);
    }

    #[When('/^the owner saves day (\d+) of "([^"]+)", read as version (\d+)$/')]
    public function saves(string $number, string $trip, string $version): void
    {
        // a null is the same as left out
        $this->run([
            'tripId' => $trip, 'dayNumber' => (int)$number, 'version' => (int)$version,
            'day' => PlanReplies::firstDayShown() + ['label' => null],
        ]);
    }

    #[When('/^the owner saves a day with (.+)$/')]
    public function savesWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no trip' => ['tripId' => null],
            'no number' => ['dayNumber' => null],
            'no version' => ['version' => null],
            'no day' => ['day' => null],
            'an empty trip' => ['tripId' => ''],
            'the number 0' => ['dayNumber' => 0],
            'the version -1' => ['version' => -1],
            'a day without kind' => ['day' => ['title' => 'To the lake']],
            'a day in words' => ['day' => 'To the lake'],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['tripId' => 'trip/1', 'dayNumber' => 1, 'version' => 3, 'day' => ['kind' => 'RIDE']]);
    }

    #[Then('day 1 is shown in short, with its new version')]
    public function isShown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::eq($this->last->value->data['trip'], PlanReplies::TRIP_SHOWN);
        Assert::eq($this->last->value->data['day'], PlanReplies::daysShown()[0]);
    }

    #[Then('/^the trips service was given the whole day (\d+) of "([^"]+)" for version (\d+)$/')]
    public function wasGiven(string $number, string $trip, string $version): void
    {
        Assert::same($this->gateway->calls, [['SaveTripPlanDay', ['input' => [
            'tripId' => $trip, 'number' => (int)$number, 'version' => (int)$version,
            'day' => PlanReplies::firstDayShown(),
        ]]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(SaveTripPlanDay::class, new Input($input));
    }
}
