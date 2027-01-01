<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListTripYear\ListTripYear;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ListTripYearContext implements Context
{
    private const array BARE = ['state' => 'PLANNED', 'rideDayCount' => 0, 'distanceMeters' => 0.0, 'climbMeters' => 0];
    private const array WISHED = ['id' => 'trip-2', 'name' => 'Hills', 'from' => '2027-06-05', 'to' => '2027-06-06'];
    private const array OVER = ['id' => 'trip-3', 'name' => 'Snow', 'from' => '2027-01-02', 'to' => '2027-01-03'];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the owner has a planned trip, one without a plan, and one that is over')]
    public function hasTrips(): void
    {
        $plan = PlanReplies::plan();
        Assert::isArray($plan['trip']);
        $this->has(26, [
            ['state' => 'FINISHED', 'plan' => ['todos' => [
                ['id' => 'todo-9', 'what' => 'Too late', 'isDone' => false],
            ]]] + self::OVER + self::BARE,
            $plan['trip'] + ['plan' => PlanReplies::head()],
            self::WISHED + self::BARE + ['plan' => null],
            ['id' => 'trip-4', 'plan' => ['todos' => [
                ['id' => 'todo-4', 'what' => 'Oil the chain', 'due' => '2027-01-20', 'isDone' => false],
            ]]] + self::WISHED + self::BARE,
        ]);
    }

    #[Given('two trips share a day off, and one goes on into the next year')]
    public function shareADay(): void
    {
        $this->has(26, [
            ['from' => '2027-12-28', 'plan' => ['daysOff' => [1, 3]]] + self::WISHED,
            ['from' => '2027-12-30', 'plan' => ['daysOff' => [1, 2, 3]]] + self::WISHED,
            ['from' => null, 'plan' => ['daysOff' => [1]]] + self::WISHED,
            ['plan' => ['daysOff' => null]] + self::WISHED,
        ]);
    }

    #[Given('the year has no trips and no number of days off')]
    public function hasNothing(): void
    {
        $this->has(null, []);
    }

    #[When('/^the owner asks for the year (\d+|nobody)$/')]
    public function asks(string $year): void
    {
        $this->last->value = $this->pipelines->run(
            ListTripYear::class,
            new Input($year === 'nobody' ? [] : ['year' => (int)$year]),
        );
    }

    #[Then('the trips are listed with what is planned and where to see them')]
    public function areListed(): void
    {
        $bare = ['datesOff' => []];
        Assert::eq($this->reply()->data['trips'], [
            self::OVER + ['state' => 'FINISHED', 'isPlanned' => true, 'adminPath' => '/trips/trip-3'] + self::BARE
                + $bare,
            PlanReplies::MEASURED + [
                'isPlanned' => true, 'summary' => 'Along the coast by bike.', 'sleep' => 'Rooms',
                'areDatesSettled' => true, 'otherDates' => [PlanReplies::LATER],
                'datesOff' => ['2027-04-30', '2027-05-02'], 'areDaysOffApproved' => false,
                'isOnSite' => false,
            ],
            self::WISHED + ['isPlanned' => false, 'adminPath' => '/trips/trip-2'] + self::BARE + $bare,
            ['id' => 'trip-4', 'isPlanned' => true, 'adminPath' => '/trips/trip-4'] + self::WISHED + self::BARE
                + $bare,
        ]);
        Assert::same($this->reply()->data['adminPath'], '/adventures');
    }

    #[Then('what is still to do is listed, the earliest first')]
    public function toDoIsListed(): void
    {
        $trip = ['tripId' => 'trip/1', 'trip' => 'Lantern Coast'];
        $isOpen = ['isDone' => true];
        Assert::eq($this->reply()->data['todos'], [
            ['tripId' => 'trip-4', 'trip' => 'Hills', 'id' => 'todo-4', 'what' => 'Oil the chain',
                'due' => '2027-01-20'],
            $trip + array_diff_key(PlanReplies::TICKETS_SHOWN, $isOpen),
            $trip + array_diff_key(PlanReplies::BED_SHOWN, $isOpen),
        ]);
    }

    #[Then(':planned of :allowance days off are planned, and :left are left')]
    public function daysOff(int $planned, int $allowance, int $left): void
    {
        Assert::same(
            $this->reply()->data['daysOff'],
            ['allowance' => $allowance, 'planned' => $planned, 'left' => $left],
        );
    }

    #[Then('no trips are listed, and it is not known how many days off are left')]
    public function nothingIsListed(): void
    {
        Assert::same($this->reply()->data, [
            'year' => 2027, 'trips' => [], 'todos' => [],
            'daysOff' => ['allowance' => null, 'planned' => 0, 'left' => null], 'adminPath' => '/adventures',
        ]);
    }

    #[Then('the trips service was asked for the year :year')]
    public function wasAsked(int $year): void
    {
        Assert::same($this->gateway->calls, [['ListTripYear', ['year' => $year]]]);
    }

    /** @param list<array<mixed>> $trips */
    private function has(?int $allowance, array $trips): void
    {
        $this->gateway->answers['ListTripYear'] = new Reply(['tripYear' => [
            'year' => 2027, 'daysOffAllowance' => $allowance, 'trips' => $trips,
        ]]);
    }

    private function reply(): Reply
    {
        Assert::isInstanceOf($this->last->value, Reply::class);

        return $this->last->value;
    }
}
