<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ChangeLap\ChangeLap;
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

final readonly class ChangeLapContext implements Context
{
    private const array CHANGES = [
        'it was none' => ['isLap' => false],
        'it was one after all' => ['isLap' => true],
        'a title' => ['title' => 'Two days around'],
        'no title' => ['title' => null],
        'why it is not the fastest' => ['notFastestBecause' => 'Not all of it was recorded.'],
        'it may be the fastest again' => ['notFastestBecause' => null],
    ];
    /** What is sent for a text that is taken away. */
    private const array TAKEN_AWAY = [
        'no title' => ['title' => ''],
        'it may be the fastest again' => ['notFastestBecause' => ''],
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the trips service changes laps')]
    public function changesLaps(): void
    {
        $this->gateway->answers['ChangeLap'] = PlanReplies::done('change the lap', ['lake' => LakeReplies::whole()]);
    }

    #[When('/^the owner says of the lap "([^"]+)": (.+)$/')]
    public function says(string $lap, string $change): void
    {
        $this->run(['lakeId' => 'lake/1', 'lapId' => $lap] + self::CHANGES[$change]);
    }

    #[When('/^the owner changes a lap with (.+)$/')]
    public function changesWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no lake' => ['lakeId' => null],
            'no lap' => ['lapId' => null],
            'an empty lake' => ['lakeId' => ''],
            'an empty lap' => ['lapId' => ''],
            'an answer in words' => ['isLap' => 'no'],
            'an empty title' => ['title' => ''],
            'a title too long' => ['title' => str_repeat('a', 201)],
            'a reason too long' => ['notFastestBecause' => str_repeat('a', 201)],
            'nothing to change' => [],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['lakeId' => 'lake/1', 'lapId' => 'lap-1']);
    }

    #[Then('the lake is shown with its laps as they are now')]
    public function isShown(): void
    {
        Assert::eq($this->last->value, new Reply(['lake' => LakeReplies::wholeShown()]));
    }

    #[Then('/^the trips service was asked to change of the lap "([^"]+)" only: (.+)$/')]
    public function wasAsked(string $lap, string $change): void
    {
        Assert::same($this->gateway->calls, [['ChangeLap', ['input' => ['lakeId' => 'lake/1', 'lapId' => $lap]
            + (self::TAKEN_AWAY[$change] ?? self::CHANGES[$change])]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ChangeLap::class, new Input($input));
    }
}
