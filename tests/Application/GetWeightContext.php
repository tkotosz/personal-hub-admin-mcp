<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetWeight\GetWeight;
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

final class GetWeightContext implements Context
{
    private const array WEIGH_IN = [
        'measuredAt' => '2026-11-20T06:30:00.000Z', 'day' => '2026-11-20', 'weightKilograms' => 71.4, 'bmi' => 22.4,
        'bodyFatPercent' => 17.1, 'bodyWaterPercent' => 60.2, 'muscleMassKilograms' => 33.1,
        'boneMassKilograms' => 3.4,
    ];
    private const array MONTH = [
        'startsOn' => '2026-11-01', 'count' => 2, 'averageKilograms' => 71.6, 'lowestKilograms' => 71.4,
        'highestKilograms' => 71.8, 'bodyFatPercent' => 17.2, 'muscleMassKilograms' => 33.0,
    ];
    private const string READ_AT = '2026-12-21T06:00:00.000Z';

    /** @var array<string, mixed> */
    private array $answer = [
        'weighIns' => ['nodes' => [self::WEIGH_IN], 'totalCount' => 2],
        'weightTrend' => [self::MONTH],
        'healthStatus' => ['lastSuccessAt' => self::READ_AT, 'problem' => null],
    ];

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryGateway $gateway,
        private readonly LastResult $lastResult,
    ) {
    }

    #[Given('the health service knows two weigh-ins')]
    public function knowsTwo(): void
    {
        $this->answers([]);
    }

    #[Given('the health service knows no weigh-ins')]
    public function knowsNone(): void
    {
        $this->answers(['weighIns' => ['nodes' => [], 'totalCount' => 0], 'weightTrend' => []]);
    }

    #[Given('the sync with Garmin fails with :message')]
    public function syncFails(string $message): void
    {
        $this->answers(['healthStatus' => [
            'lastSuccessAt' => self::READ_AT,
            'problem' => ['message' => $message, 'whatToDo' => 'Grant it on Connections.'],
        ]]);
    }

    #[Given('/^the health service (is down|answers without a (?:list|count|trend|status))$/')]
    public function trouble(string $trouble): void
    {
        match ($trouble) {
            'is down' => $this->gateway->answers['GetWeight'] = new Problem('unavailable', 'Hub is down.'),
            'answers without a list' => $this->answers(['weighIns' => ['totalCount' => 2]]),
            'answers without a count' => $this->answers(['weighIns' => ['nodes' => []]]),
            'answers without a trend' => $this->answers(['weightTrend' => null]),
            default => $this->answers(['healthStatus' => null]),
        };
    }

    #[When('the owner asks for the weight')]
    public function asks(): void
    {
        $this->ask([]);
    }

    #[When('the owner asks for the weight by :by from :from to :to')]
    public function asksFor(string $by, string $from, string $to): void
    {
        $this->ask(['by' => $by, 'from' => $from, 'to' => $to]);
    }

    #[When('/^the owner asks for the weight with (a .+)$/')]
    public function asksWith(string $problem): void
    {
        $this->ask(match ($problem) {
            'a course by year' => ['by' => 'YEAR'],
            'a day that does not exist' => ['from' => '2026-02-30'],
            default => ['to' => '2026-12-01T10:00:00'],
        });
    }

    #[Then('the latest weigh-in is :kilograms kg of :count in all')]
    public function latestIs(float $kilograms, int $count): void
    {
        $data = $this->data();
        Assert::same($data['latest'], self::WEIGH_IN);
        Assert::same(self::WEIGH_IN['weightKilograms'], $kilograms);
        Assert::same($data['weighIns'], $count);
        Assert::same($data['readFromGarminAt'], self::READ_AT);
    }

    #[Then('the course has the month of :startsOn')]
    public function courseHas(string $startsOn): void
    {
        $data = $this->data();
        Assert::same($data['by'], 'MONTH');
        Assert::same($data['trend'], [['startsOn' => $startsOn] + self::MONTH]);
        Assert::null($data['syncProblem']);
    }

    #[Then('there is no weigh-in and no course')]
    public function nothing(): void
    {
        $data = $this->data();
        Assert::null($data['latest']);
        Assert::same($data['weighIns'], 0);
        Assert::same($data['trend'], []);
    }

    #[Then('the problem is :message')]
    public function problemIs(string $message): void
    {
        Assert::same(
            $this->data()['syncProblem'],
            ['message' => $message, 'whatToDo' => 'Grant it on Connections.'],
        );
    }

    #[Then('the health service was asked by :by from :from to :to')]
    public function wasAskedFor(string $by, string $from, string $to): void
    {
        Assert::same($this->gateway->calls, [['GetWeight', ['by' => $by, 'from' => $from, 'to' => $to]]]);
    }

    #[Then('the health service was asked by week for everything')]
    public function wasAskedForEverything(): void
    {
        Assert::same($this->gateway->calls, [['GetWeight', ['by' => 'WEEK']]]);
    }

    #[Then('the health service is asked nothing')]
    public function isAskedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $changed */
    private function answers(array $changed): void
    {
        $this->answer = $changed + $this->answer;
        $this->gateway->answers['GetWeight'] = new Reply($this->answer);
    }

    /** @param array<string, mixed> $input */
    private function ask(array $input): void
    {
        $this->lastResult->value = $this->pipelines->run(GetWeight::class, new Input($input));
    }

    /** @return array<mixed> */
    private function data(): array
    {
        Assert::isInstanceOf($this->lastResult->value, Reply::class);

        return $this->lastResult->value->data;
    }
}
