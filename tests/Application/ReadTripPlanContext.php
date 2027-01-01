<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ReadTripPlan\ReadTripPlan;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ReadTripPlanContext implements Context
{
    private const array ABOUT = ['trip' => PlanReplies::MEASURED, 'timeZone' => 'Europe/Norland'];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('a trip of three days is planned')]
    public function isPlanned(): void
    {
        $this->answers(PlanReplies::plan());
    }

    #[Given('there is no such trip')]
    public function isNot(): void
    {
        $this->answers(null);
    }

    #[Given('the plan is answered without its trip')]
    public function isNameless(): void
    {
        $this->answers(['trip' => null] + PlanReplies::plan());
    }

    #[When('the owner opens the plan of :trip')]
    public function opens(string $trip): void
    {
        $this->run(['tripId' => $trip]);
    }

    #[When('the owner opens day :number of :trip')]
    public function opensDay(int $number, string $trip): void
    {
        $this->run(['tripId' => $trip, 'dayNumber' => $number]);
    }

    #[Then('the plan is shown with its days in short')]
    public function isShown(): void
    {
        Assert::eq($this->last->value, new Reply(self::ABOUT + [
            'plan' => PlanReplies::headShown(), 'days' => PlanReplies::daysShown(),
        ]));
    }

    #[Then('day 1 is shown whole, with its version and which of its ways are drawn')]
    public function dayIsShown(): void
    {
        Assert::eq($this->last->value, new Reply(self::ABOUT + [
            'dayNumber' => 1, 'date' => '2027-04-30', 'version' => 4, 'isDrawn' => true, 'drawnVersions' => [1],
            'day' => PlanReplies::firstDayShown(),
        ]));
    }

    #[Then('day 3 is shown empty, with version 0')]
    public function emptyDayIsShown(): void
    {
        Assert::eq($this->last->value, new Reply(self::ABOUT + [
            'dayNumber' => 3, 'date' => '2027-05-02', 'version' => 0, 'isDrawn' => false, 'drawnVersions' => [],
            'day' => ['kind' => 'REST', 'open' => [], 'chosen' => 0, 'versions' => [], 'notes' => [],
                'otherWays' => [], 'sights' => []],
        ]));
    }

    #[Then('day 2 is shown as not drawn')]
    public function isNotDrawn(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::false($this->last->value->data['isDrawn']);
    }

    #[Then('/^the plan of "([^"]+)" was asked for (in short|whole)$/')]
    public function wasAsked(string $trip, string $how): void
    {
        Assert::same($this->gateway->calls, [['ReadTripPlan', ['id' => $trip, 'whole' => $how === 'whole']]]);
    }

    /** @param array<string, mixed>|null $plan */
    private function answers(?array $plan): void
    {
        $this->gateway->answers['ReadTripPlan'] = new Reply(['tripPlan' => $plan]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ReadTripPlan::class, new Input($input));
    }
}
