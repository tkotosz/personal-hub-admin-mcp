<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ChangeTripPlanPlaces\ChangeTripPlanPlaces;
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

final readonly class ChangeTripPlanPlacesContext implements Context
{
    private const array WAYS = [
        'the way of day 1' => [],
        'the second version of day 1' => ['versionIndex' => 1],
        'the first other way of day 1' => ['otherWayIndex' => 0],
    ];
    private const array DAY = ['tripId' => 'trip/1', 'dayNumber' => 1, 'version' => 3];
    private const array ADDED = ['name' => 'Old mill', 'kind' => 'SIGHT', 'latitude' => 12.5, 'longitude' => -34.25];
    private const array CHANGED = ['name' => 'Spring', 'alongMeters' => 4000, 'note' => ''];
    private const array REMOVED = ['name' => 'Closed shop'];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the trips service changes places')]
    public function changesPlaces(): void
    {
        $this->gateway->answers['ChangeTripPlanPlaces']
            = PlanReplies::done('change the places', ['plan' => PlanReplies::plan()]);
    }

    #[When('/^the owner changes places on (.+ day 1) of "([^"]+)"$/')]
    public function changes(string $way, string $trip): void
    {
        $this->run(['tripId' => $trip] + self::WAYS[$way] + self::DAY + [
            'add' => [self::ADDED + ['url' => null]], 'change' => [self::CHANGED], 'remove' => [self::REMOVED],
        ]);
    }

    #[When('/^the owner changes places with (.+)$/')]
    public function changesWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no trip' => ['tripId' => null],
            'no number' => ['dayNumber' => null],
            'no version' => ['version' => null],
            'the number 61' => ['dayNumber' => 61],
            'the version -1' => ['version' => -1],
            'the way -1' => ['versionIndex' => -1],
            'the other way -1' => ['otherWayIndex' => -1],
            'two ways' => ['versionIndex' => 0, 'otherWayIndex' => 0],
            'nothing to do' => ['remove' => null],
            'empty lists' => ['add' => [], 'change' => [], 'remove' => []],
            'a place in words' => ['add' => ['Old mill']],
            'one place alone' => ['remove' => self::REMOVED],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + self::DAY + ['remove' => [self::REMOVED]]);
    }

    #[Then('the day with its changed places is shown in short')]
    public function isShown(): void
    {
        Assert::eq($this->last->value, new Reply([
            'trip' => PlanReplies::TRIP_SHOWN, 'day' => PlanReplies::daysShown()[0],
        ]));
    }

    #[Then('/^the trips service was asked to change the places on (.+ day 1) of "([^"]+)"$/')]
    public function wasAsked(string $way, string $trip): void
    {
        Assert::eq($this->gateway->calls, [['ChangeTripPlanPlaces', ['input' => [
            'tripId' => $trip, 'number' => 1, 'version' => 3, 'ofVersion' => self::WAYS[$way]['versionIndex'] ?? null,
            'ofOtherWay' => self::WAYS[$way]['otherWayIndex'] ?? null, 'add' => [self::ADDED],
            'change' => [self::CHANGED], 'remove' => [self::REMOVED],
        ]]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ChangeTripPlanPlaces::class, new Input($input));
    }
}
