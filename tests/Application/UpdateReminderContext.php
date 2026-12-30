<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\UpdateReminder\UpdateReminder;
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

final readonly class UpdateReminderContext implements Context
{
    private const string OCCURRENCE = '2027-01-15@3';

    private const array DEFINITION = [
        'title' => 'Water the plants',
        'date' => '2027-01-01',
        'time' => '09:00',
        'zone' => 'Europe/Budapest',
        'repeat' => '* * 5',
        'steps' => [['days' => 1, 'at' => '18:00'], ['minutes' => 0]],
        'context' => 'plants',
        'sticky' => false,
        'somethingNewer' => ['kept' => true],
    ];

    private const array SAVED = ['id' => 'r1', 'occurrence' => '2027-01-15@4', 'status' => 'OPEN'];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('an open reminder with alert steps, a subject and a repeat')]
    public function open(): void
    {
        $this->reads([]);
        $this->gateway->answers['UpdateReminder'] = new Reply([
            'updateAutomationReminder' => ['reminder' => self::SAVED, 'userErrors' => []],
        ]);
    }

    #[Given('/^the reminder is ((?:not|kept|completed|at|without).*)$/')]
    public function isInState(string $state): void
    {
        match ($state) {
            'not there' => $this->gateway->answers['ReadReminder'] = new Reply(['automationReminder' => null]),
            'kept by an automation rule' => $this->reads(['source' => 'rule:plants']),
            'completed' => $this->reads(['status' => 'DONE']),
            'at a later occurrence' => $this->reads(['occurrence' => '2027-01-22@4', 'date' => '2027-01-22']),
            'without a definition' => $this->reads(['definition' => null]),
            'not readable' => $this->gateway->answers['ReadReminder']
                = new Problem('unavailable', 'Hub could not complete this read.'),
            default => throw new RuntimeException("Unknown state $state"),
        };
    }

    #[Given('the reminder changes before it is saved')]
    public function changesMeanwhile(): void
    {
        $this->gateway->answers['UpdateReminder'] = new Reply([
            'updateAutomationReminder' => [
                'reminder' => null,
                'userErrors' => [['code' => 'INVALID_REMINDER', 'path' => ['occurrence']]],
            ],
        ]);
    }

    #[When('the owner changes the reminder\'s :field to :value')]
    public function changes(string $field, string $value): void
    {
        $this->update([$field => $value]);
    }

    #[When('the owner renames the reminder, moves it to :day and makes it stay until answered')]
    public function changesSeveral(string $day): void
    {
        $this->update(['title' => ' Feed the fish ', 'date' => $day, 'sticky' => true]);
    }

    #[When('the owner makes the reminder end with its day')]
    public function makesItClose(): void
    {
        $this->update(['closesItself' => true]);
    }

    #[When('the owner takes the :field off the reminder')]
    public function takesOff(string $field): void
    {
        $this->update([$field => null]);
    }

    #[When('/^the owner changes the reminder with (.+)$/')]
    public function changesWith(string $problem): void
    {
        $this->update(match ($problem) {
            'nothing' => [],
            'an empty title' => ['title' => ' '],
            'no title' => ['title' => null],
            'a day that does not exist' => ['date' => '2027-02-30'],
            'no day' => ['date' => null],
            'a time that is not one' => ['time' => '24:00'],
            'a time with more after it' => ['time' => '09:00:00'],
            'a time with more before' => ['time' => 'at 09:00'],
            'a number as time' => ['time' => 9],
            'an empty repeat' => ['repeat' => ''],
            'a number as repeat' => ['repeat' => 5],
            'a word for staying' => ['sticky' => 'yes'],
            'no staying' => ['sticky' => null],
            'a word for closing' => ['closesItself' => 'yes'],
            'no reminder named' => ['id' => '', 'title' => 'Feed the fish'],
            'no occurrence named' => ['occurrence' => '', 'title' => 'Feed the fish'],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the changed reminder is returned')]
    public function returnsIt(): void
    {
        Assert::eq($this->last->value, new Reply(['reminder' => self::SAVED]));
    }

    #[Then('the reminder is saved with only its :field changed')]
    public function savedWithOneChange(string $field): void
    {
        $this->saved([$field => '10:30'] + self::DEFINITION);
    }

    #[Then('the reminder is saved with the new name, day and staying, and all else as it was')]
    public function savedWithSeveral(): void
    {
        $this->saved(['title' => 'Feed the fish', 'date' => '2027-02-01', 'sticky' => true] + self::DEFINITION);
    }

    #[Then('the reminder is saved to close by itself, and all else as it was')]
    public function savedToClose(): void
    {
        $this->saved(['closesItself' => true] + self::DEFINITION);
    }

    #[Then('the reminder is saved without its :field, and all else as it was')]
    public function savedWithout(string $field): void
    {
        $this->saved(array_diff_key(self::DEFINITION, [$field => 0]));
    }

    #[Then('no reminder is saved')]
    public function nothingSaved(): void
    {
        Assert::same($this->gateway->calls, [['ReadReminder', ['id' => 'r1']]]);
    }

    #[Then('no reminder is read or saved')]
    public function nothingAsked(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $different */
    private function reads(array $different): void
    {
        $this->gateway->answers['ReadReminder'] = new Reply(['automationReminder' => $different + [
            'id' => 'r1',
            'status' => 'OPEN',
            'occurrence' => self::OCCURRENCE,
            'date' => '2027-01-15',
            'source' => 'owner',
            'definition' => self::DEFINITION,
        ]]);
    }

    /** @param array<string, mixed> $input */
    private function update(array $input): void
    {
        $this->last->value = $this->pipelines->run(
            UpdateReminder::class,
            new Input($input + ['id' => 'r1', 'occurrence' => self::OCCURRENCE]),
        );
    }

    /** @param array<string, mixed> $definition */
    private function saved(array $definition): void
    {
        Assert::count($this->gateway->calls, 2);
        [$operation, $variables] = $this->gateway->calls[1];
        Assert::same($operation, 'UpdateReminder');
        Assert::eq($variables, ['id' => 'r1', 'occurrence' => self::OCCURRENCE, 'definition' => $definition]);
    }
}
