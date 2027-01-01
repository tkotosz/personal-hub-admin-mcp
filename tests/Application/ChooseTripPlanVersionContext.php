<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ChooseTripPlanVersion\ChooseTripPlanVersion;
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

final readonly class ChooseTripPlanVersionContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the trips service chooses versions')]
    public function choosesVersions(): void
    {
        $this->gateway->answers['ChooseTripPlanVersion'] = PlanReplies::done(
            'choose the version',
            ['plan' => PlanReplies::plan()],
        );
    }

    #[When('/^the owner chooses version (\d+) of day (\d+) of "([^"]+)"$/')]
    public function chooses(string $version, string $number, string $trip): void
    {
        $this->run(['tripId' => $trip, 'dayNumber' => (int)$number, 'versionIndex' => (int)$version]);
    }

    #[When('/^the owner chooses a version with (.+)$/')]
    public function choosesWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no trip' => ['tripId' => null],
            'no number' => ['dayNumber' => null],
            'no version' => ['versionIndex' => null],
            'an empty trip' => ['tripId' => ''],
            'the number 0' => ['dayNumber' => 0],
            'the version -1' => ['versionIndex' => -1],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['tripId' => 'trip/1', 'dayNumber' => 1, 'versionIndex' => 1]);
    }

    #[Then('the days with versions are shown, each with the chosen one')]
    public function areShown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::eq($this->last->value->data['trip'], PlanReplies::TRIP_SHOWN);
        Assert::eq($this->last->value->data['days'], [PlanReplies::daysShown()[0]]);
    }

    #[Then('/^the trips service was asked to choose version (\d+) of day (\d+) of "([^"]+)"$/')]
    public function wasAsked(string $version, string $number, string $trip): void
    {
        Assert::same($this->gateway->calls, [
            ['ChooseTripPlanVersion', ['tripId' => $trip, 'number' => (int)$number, 'version' => (int)$version]],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ChooseTripPlanVersion::class, new Input($input));
    }
}
