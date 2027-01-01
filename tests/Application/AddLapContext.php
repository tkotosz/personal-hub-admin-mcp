<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AddLap\AddLap;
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

final readonly class AddLapContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the trips service adds laps')]
    public function addsLaps(): void
    {
        $this->gateway->answers['AddLap'] = PlanReplies::done('add the lap', ['lake' => LakeReplies::whole()]);
    }

    #[When('/^the owner says that (.+) went around "([^"]+)"$/')]
    public function adds(string $rides, string $lake): void
    {
        $this->run(['lakeId' => $lake, 'activityIds' => explode(', then ', $rides)]);
    }

    #[When('/^the owner adds a lap with (.+)$/')]
    public function addsWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no lake' => ['lakeId' => null],
            'no rides' => ['activityIds' => null],
            'an empty lake' => ['lakeId' => ''],
            'an empty list' => ['activityIds' => []],
            'an empty ride' => ['activityIds' => ['ride-1', '']],
            '61 rides' => ['activityIds' => array_fill(0, 61, 'ride-1')],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['lakeId' => 'lake/1', 'activityIds' => ['ride-1']]);
    }

    #[Then('the lake is shown with the lap that was added')]
    public function isShown(): void
    {
        Assert::eq($this->last->value, new Reply(['lake' => LakeReplies::wholeShown()]));
    }

    #[Then('/^the trips service was asked to add (.+) as one lap of "([^"]+)"$/')]
    public function wasAsked(string $rides, string $lake): void
    {
        Assert::same($this->gateway->calls, [
            ['AddLap', ['input' => ['lakeId' => $lake, 'activityIds' => explode(', then ', $rides)]]],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(AddLap::class, new Input($input));
    }
}
