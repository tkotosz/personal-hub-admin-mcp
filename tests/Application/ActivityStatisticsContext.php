<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ActivityStatistics\ActivityStatistics;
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

final class ActivityStatisticsContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryGateway $gateway,
        private readonly LastResult $lastResult,
    ) {
    }

    #[Given('activity totals include yearly cycling values')]
    public function totals(): void
    {
        $this->gateway->answers['ActivityStatistics'] = new Reply([
            'activityTotals' => [[
                'key' => '2026',
                'count' => 3,
                'distanceMeters' => 12000.0,
                'durationSeconds' => 3600,
                'elevationGainMeters' => 100.0,
            ]],
        ]);
    }
    #[Given('activity totals are unavailable')]
    public function unavailable(): void
    {
        $this->gateway->answers['ActivityStatistics'] = new Problem('unavailable', 'Activities is down.');
    }
    #[When('the owner asks for yearly activity statistics for cycling')]
    public function yearlyCycling(): void
    {
        $this->lastResult->value = $this->pipelines->run(
            ActivityStatistics::class,
            new Input(['groupBy' => 'YEAR', 'sport' => 'cycling']),
        );
    }
    #[When('the owner asks for yearly activity statistics')]
    public function yearly(): void
    {
        $this->lastResult->value = $this->pipelines->run(ActivityStatistics::class, new Input(['groupBy' => 'YEAR']));
    }
    #[When('the owner asks for daily activity statistics')]
    public function daily(): void
    {
        $this->lastResult->value = $this->pipelines->run(ActivityStatistics::class, new Input(['groupBy' => 'DAY']));
    }
    #[Then('the totals and UTC units are returned')]
    public function totalsReturned(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Reply::class);
        $reply = $this->lastResult->value;
        Assert::eq($reply->data, [
            'filters' => ['groupBy' => 'YEAR', 'from' => null, 'to' => null, 'sport' => 'cycling'],
            'units' => [
                'distance' => 'meters',
                'duration' => 'seconds',
                'elevationGain' => 'meters',
                'periodTimeZone' => 'UTC',
            ],
            'activityTotals' => [[
                'key' => '2026',
                'count' => 3,
                'distanceMeters' => 12000.0,
                'durationSeconds' => 3600,
                'elevationGainMeters' => 100.0,
            ]],
        ]);
    }
    #[Then('the activity statistics input is refused')]
    public function badInput(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Problem::class);
        Assert::eq($this->lastResult->value->kind, 'invalid_input');
    }
    #[Then('activity statistics are unavailable')]
    public function unavailableResult(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Problem::class);
        Assert::eq($this->lastResult->value->kind, 'unavailable');
    }
}
