<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetSleepAndHeart\GetSleepAndHeart;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final class GetSleepAndHeartContext implements Context
{
    private const array NIGHT = [
        'day' => '2026-11-20', 'bedtime' => '23:10', 'wakeTime' => '06:45', 'asleepMinutes' => 440, 'napMinutes' => 0,
        'deepMinutes' => 80, 'lightMinutes' => 260, 'remMinutes' => 100, 'awakeMinutes' => 15, 'score' => 82,
        'averageHeartRate' => 52,
    ];
    private const array HEART_DAY = [
        'day' => '2026-11-21', 'resting' => 50, 'lowest' => 45, 'highest' => 141,
        'hrv' => ['lastNight' => 61, 'weekly' => 58, 'usualFrom' => 50, 'usualTo' => 70, 'status' => 'BALANCED'],
    ];
    private const array SLEEP_MONTH = [
        'startsOn' => '2026-11-01', 'count' => 2, 'averageMinutes' => 430, 'shortestMinutes' => 420,
        'longestMinutes' => 440, 'deepMinutes' => 78, 'lightMinutes' => 255, 'remMinutes' => 97, 'awakeMinutes' => 17,
        'score' => 80.5, 'averageHeartRate' => 52.5,
    ];
    private const array HEART_MONTH = [
        'startsOn' => '2026-11-01', 'count' => 3, 'averageResting' => 50.7, 'lowestResting' => 50,
        'highestResting' => 52, 'averageHrv' => 59.5,
    ];
    private const string READ_AT = '2026-12-21T06:00:00.000Z';

    /** @var array<string, mixed> */
    private array $answer = [
        'nights' => ['nodes' => [self::NIGHT], 'totalCount' => 2],
        'heartDays' => ['nodes' => [self::HEART_DAY], 'totalCount' => 3],
        'sleepTrend' => [self::SLEEP_MONTH],
        'heartTrend' => [self::HEART_MONTH],
        'healthStatus' => ['lastSuccessAt' => self::READ_AT, 'problem' => null],
    ];

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryGateway $gateway,
        private readonly LastResult $lastResult,
    ) {
    }

    #[Given('two nights and three days of heart rate are known')]
    public function known(): void
    {
        $this->answers([]);
    }

    #[Given('no nights and no heart rates are known')]
    public function knowsNone(): void
    {
        $none = ['nodes' => [], 'totalCount' => 0];
        $this->answers(['nights' => $none, 'heartDays' => $none, 'sleepTrend' => [], 'heartTrend' => []]);
    }

    #[Given('the latest day has no heart rate variability')]
    public function withoutVariability(): void
    {
        $this->answers(['heartDays' => ['nodes' => [['hrv' => null] + self::HEART_DAY], 'totalCount' => 3]]);
    }

    #[Given('following Garmin\'s sleep and heart fails with :message')]
    public function syncFails(string $message): void
    {
        $this->answers(['healthStatus' => [
            'lastSuccessAt' => self::READ_AT,
            'problem' => ['message' => $message, 'whatToDo' => 'Grant it on Connections.'],
        ]]);
    }

    #[Given('/^the answer on sleep and heart (does not come|has no .+)$/')]
    public function trouble(string $trouble): void
    {
        match ($trouble) {
            'does not come' => $this->gateway->answers['GetSleepAndHeart'] = new Problem('unavailable', 'Hub is down.'),
            'has no nights' => $this->answers(['nights' => ['totalCount' => 2]]),
            'has no count of the nights' => $this->answers(['nights' => ['nodes' => []]]),
            'has no heart rates' => $this->answers(['heartDays' => null]),
            'has no course of the sleep' => $this->answers(['sleepTrend' => null]),
            'has no course of the heart' => $this->answers(['heartTrend' => null]),
            default => $this->answers(['healthStatus' => null]),
        };
    }

    #[When('the owner asks for sleep and heart')]
    public function asks(): void
    {
        $this->ask([]);
    }

    #[When('the owner asks for sleep and heart by :by from :from to :to')]
    public function asksFor(string $by, string $from, string $to): void
    {
        $this->ask(['by' => $by, 'from' => $from, 'to' => $to]);
    }

    #[When('/^the owner asks for sleep and heart with (a .+)$/')]
    public function asksWith(string $problem): void
    {
        $this->ask(match ($problem) {
            'a course by year' => ['by' => 'YEAR'],
            'a day that does not exist' => ['from' => '2026-02-30'],
            default => ['to' => '2026-12-01T10:00:00Z'],
        });
    }

    #[Then('the latest night is that of :day, of :count in all')]
    public function latestNight(string $day, int $count): void
    {
        $data = $this->data();
        Assert::same($data['latestNight'], ['day' => $day] + self::NIGHT);
        Assert::same($data['nights'], $count);
        Assert::same($data['readFromGarminAt'], self::READ_AT);
    }

    #[Then('the latest heart rate is that of :day, of :count in all')]
    public function latestHeartDay(string $day, int $count): void
    {
        $data = $this->data();
        Assert::same($data['latestHeartDay'], ['day' => $day] + self::HEART_DAY);
        Assert::same($data['heartDays'], $count);
    }

    #[Then('the latest heart rate comes without variability')]
    public function comesWithoutVariability(): void
    {
        Assert::eq($this->data()['latestHeartDay'], ['hrv' => null] + self::HEART_DAY);
    }

    #[Then('sleep and heart have a course with the month of :startsOn')]
    public function courses(string $startsOn): void
    {
        $data = $this->data();
        Assert::same($data['by'], 'MONTH');
        Assert::same($data['sleepTrend'], [['startsOn' => $startsOn] + self::SLEEP_MONTH]);
        Assert::same($data['heartTrend'], [['startsOn' => $startsOn] + self::HEART_MONTH]);
        Assert::null($data['syncProblem']);
    }

    #[Then('there is no night, no heart rate and no course')]
    public function nothing(): void
    {
        $data = $this->data();
        Assert::null($data['latestNight']);
        Assert::same($data['nights'], 0);
        Assert::null($data['latestHeartDay']);
        Assert::same($data['heartDays'], 0);
        Assert::same($data['sleepTrend'], []);
        Assert::same($data['heartTrend'], []);
    }

    #[Then('sleep and heart come with the problem :message')]
    public function problemIs(string $message): void
    {
        Assert::same(
            $this->data()['syncProblem'],
            ['message' => $message, 'whatToDo' => 'Grant it on Connections.'],
        );
    }

    #[Then('sleep and heart were asked for by :by from :from to :to')]
    public function wasAskedFor(string $by, string $from, string $to): void
    {
        Assert::same($this->gateway->calls, [['GetSleepAndHeart', ['by' => $by, 'from' => $from, 'to' => $to]]]);
    }

    #[Then('sleep and heart were asked for by week for everything')]
    public function wasAskedForEverything(): void
    {
        Assert::same($this->gateway->calls, [['GetSleepAndHeart', ['by' => 'WEEK']]]);
    }

    #[Then('nothing is asked about sleep and heart')]
    public function isAskedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $changed */
    private function answers(array $changed): void
    {
        $this->answer = $changed + $this->answer;
        $this->gateway->answers['GetSleepAndHeart'] = new Reply($this->answer);
    }

    /** @param array<string, mixed> $input */
    private function ask(array $input): void
    {
        $this->lastResult->value = $this->pipelines->run(GetSleepAndHeart::class, new Input($input));
    }

    /** @return array<mixed> */
    private function data(): array
    {
        Assert::isInstanceOf($this->lastResult->value, Reply::class);

        return $this->lastResult->value->data;
    }
}
