<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SaveLake\SaveLake;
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

final readonly class SaveLakeContext implements Context
{
    private const array NEW = [
        'name' => 'Mirror Lake', 'loopMeters' => 42000, 'timeZone' => 'Europe/Norland', 'fileId' => 'file-1',
    ];
    private const array CHANGES = [
        'another shape' => ['fileId' => 'file-2'],
        'another loop' => ['loopMeters' => 41500.5],
        'a page of its own' => ['hasPage' => true],
        'no page of its own' => ['hasPage' => false],
        'its place to visit' => ['spotId' => 'spot-1'],
        'another line' => ['text' => 'Once around, every spring.'],
        'no line' => ['text' => null],
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the trips service saves lakes')]
    public function savesLakes(): void
    {
        $this->gateway->answers['SaveLake'] = PlanReplies::done('save the lake', ['lake' => LakeReplies::whole()]);
    }

    #[When('the owner puts :name on the list')]
    public function puts(string $name): void
    {
        $this->run(['name' => $name] + self::NEW);
    }

    #[When('/^the owner changes the lake "([^"]+)": (.+)$/')]
    public function changes(string $id, string $change): void
    {
        $this->run(['lakeId' => $id] + self::CHANGES[$change]);
    }

    #[When('/^the owner puts a lake on the list with (.+)$/')]
    public function putsWith(string $problem): void
    {
        $this->run(match ($problem) {
            'no name' => ['name' => null],
            'no loop' => ['loopMeters' => null],
            'no time zone' => ['timeZone' => null],
            'no file' => ['fileId' => null],
            'a loop of 0' => ['loopMeters' => 0],
            'a loop in words' => ['loopMeters' => '42 km'],
            'a name too long' => ['name' => str_repeat('a', 121)],
            'a line too long' => ['text' => str_repeat('a', 201)],
            'an empty line' => ['text' => ''],
            'an empty place' => ['spotId' => ''],
            'a page in words' => ['hasPage' => 'yes'],
            'an empty lake' => ['lakeId' => ''],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + self::NEW);
    }

    #[When('the owner changes nothing of the lake :id')]
    public function changesNothing(string $id): void
    {
        $this->run(['lakeId' => $id]);
    }

    #[Then('the saved lake is shown with the laps found')]
    public function isShown(): void
    {
        Assert::eq($this->last->value, new Reply(['lake' => LakeReplies::wholeShown()]));
    }

    #[Then('the trips service was asked to put :name on the list')]
    public function wasAskedForNew(string $name): void
    {
        Assert::same($this->gateway->calls, [
            ['SaveLake', ['input' => ['name' => $name, 'loopMeters' => 42000.0] + self::NEW]],
        ]);
    }

    #[Then('/^the trips service was asked to change of the lake "([^"]+)" only (.+)$/')]
    public function wasAskedForChange(string $id, string $change): void
    {
        $asked = $change === 'no line' ? ['text' => ''] : self::CHANGES[$change];
        Assert::same($this->gateway->calls, [['SaveLake', ['input' => ['id' => $id] + $asked]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(SaveLake::class, new Input($input));
    }
}
