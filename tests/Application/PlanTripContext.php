<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\PlanTrip\PlanTrip;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class PlanTripContext implements Context
{
    private const array DATES = ['from' => '2027-04-30', 'to' => '2027-05-02', 'timeZone' => 'Europe/Norland'];
    private const array SUMMARY = ['summary' => 'Along the coast by bike.'];
    private const array CHANGES = [
        'another summary and no people' => self::SUMMARY + ['people' => null],
        'a summary' => self::SUMMARY,
        'other days off' => ['daysOff' => [1, 2]],
        'other days of working' => ['workDays' => [3]],
        'a later start' => ['from' => '2027-05-01'],
        'an earlier end' => ['to' => '2027-05-01'],
        'another time zone' => ['timeZone' => 'Europe/London'],
        'another name' => ['name' => 'Harbor Coast'],
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the trips service makes trips')]
    public function makesTrips(): void
    {
        $this->gateway->answers['CreateTrip'] = PlanReplies::done('make the trip', ['trip' => PlanReplies::TRIP]);
    }

    #[Given('the trips service changes trips')]
    public function changesTrips(): void
    {
        $this->gateway->answers['ChangeTrip'] = PlanReplies::done('change the trip', ['trip' => PlanReplies::TRIP]);
    }

    #[Given('the trips service changes plans')]
    public function changesPlans(): void
    {
        $this->gateway->answers['PlanTrip'] = PlanReplies::done('change the plan', ['plan' => PlanReplies::plan()]);
    }

    #[When('/^the owner plans the new trip "([^"]+)"$/')]
    public function plans(string $name): void
    {
        $this->run(['name' => $name] + self::DATES);
    }

    #[When('/^the owner plans the new trip "([^"]+)" from an idea, with a summary and a to-do$/')]
    public function plansFromAnIdea(string $name): void
    {
        $this->run(['name' => $name, 'ideaIds' => ['spot-1'], 'areDatesSettled' => false] + self::DATES + self::SUMMARY
            + ['todos' => [['what' => 'Book the bed', 'note' => null]]]);
    }

    #[When('/^the owner changes the (?:plan of|trip) "([^"]+)": (.+)$/')]
    public function changes(string $trip, string $change): void
    {
        $this->run(['tripId' => $trip] + ($change === 'the site and a summary'
            ? self::SUMMARY + ['isOnSite' => true]
            : self::CHANGES[$change]));
    }

    #[When('the owner changes the name and the summary of :trip')]
    public function changesBoth(string $trip): void
    {
        $this->run(['tripId' => $trip, 'name' => 'Harbor Coast'] + self::SUMMARY);
    }

    #[When('/^the owner plans a trip with (.+)$/')]
    public function plansWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no name' => self::DATES,
            'no first day' => ['from' => null, 'name' => 'Coast'] + self::DATES,
            'no last day' => ['to' => null, 'name' => 'Coast'] + self::DATES,
            'no time zone' => ['timeZone' => null, 'name' => 'Coast'] + self::DATES,
            'a name of 121 characters' => ['name' => str_repeat('é', 121)] + self::DATES,
            'a first day that is none' => ['from' => '2027-04-31', 'name' => 'Coast'] + self::DATES,
            'a last day that is none' => ['to' => 'May', 'name' => 'Coast'] + self::DATES,
            'an empty time zone' => ['timeZone' => '', 'name' => 'Coast'] + self::DATES,
            'an empty ID' => ['tripId' => ''] + self::SUMMARY,
            'an ID and nothing to change' => ['tripId' => 'trip/1', 'name' => null],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the trip is shown with where to see it, and nothing of its plan')]
    public function tripIsShown(): void
    {
        $this->shows(null);
    }

    #[Then('the trip is shown with its plan')]
    public function planIsShown(): void
    {
        $this->shows(PlanReplies::headShown());
    }

    #[Then('the trips service was only asked to make :name')]
    public function onlyMade(string $name): void
    {
        $this->asked([['CreateTrip', ['name' => $name] + self::DATES]]);
    }

    #[Then('the trips service was asked to make :name from the idea, then to save the summary and the to-do')]
    public function madeFromTheIdea(string $name): void
    {
        $this->asked([
            ['CreateTrip', ['name' => $name] + self::DATES + ['ideaIds' => ['spot-1'], 'areDatesSettled' => false]],
            ['PlanTrip', ['tripId' => 'trip/1'] + self::SUMMARY + ['todos' => [['what' => 'Book the bed']]]],
        ]);
    }

    #[Then('/^the trips service was given for "([^"]+)" only (.+)$/')]
    public function wasGiven(string $trip, string $change): void
    {
        $this->asked([['PlanTrip', ['tripId' => $trip] + self::CHANGES[$change]]]);
    }

    #[Then('/^the trips service was asked to change of the trip "([^"]+)" only (.+)$/')]
    public function wasAskedToChange(string $trip, string $change): void
    {
        $this->asked([['ChangeTrip', ['id' => $trip] + self::CHANGES[$change]]]);
    }

    #[Then('the trips service was asked to change the trip first, then its plan')]
    public function changedBoth(): void
    {
        $this->asked([
            ['ChangeTrip', ['id' => 'trip/1', 'name' => 'Harbor Coast']],
            ['PlanTrip', ['tripId' => 'trip/1'] + self::SUMMARY],
        ]);
    }

    #[Then('the reason of the trips service is said as well')]
    public function reasonIsSaid(): void
    {
        Assert::isInstanceOf($this->last->value, Problem::class);
        Assert::contains(
            $this->last->value->message,
            'do not make the trip again. Of the plan: nothing was changed (INVALID at input.here): Made up for the',
        );
    }

    #[Then('it is refused as :kind and nothing else is said before the reason')]
    public function onlyTheReason(string $kind): void
    {
        Assert::isInstanceOf($this->last->value, Problem::class);
        Assert::same($this->last->value->kind, $kind);
        Assert::startsWith($this->last->value->message, 'Nothing was changed (INVALID');
    }

    /** @param array<string, mixed>|null $plan */
    private function shows(?array $plan): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::eq($this->last->value->data['trip'], PlanReplies::TRIP_SHOWN);
        Assert::eq($this->last->value->data['plan'], $plan);
    }

    /** @param list<array{string, array<string, mixed>}> $inputs */
    private function asked(array $inputs): void
    {
        Assert::same($this->gateway->calls, array_map(
            static fn(array $call): array => [$call[0], ['input' => $call[1]]],
            $inputs,
        ));
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(PlanTrip::class, new Input($input));
    }
}
