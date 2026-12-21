<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\SnoozeReminder\SnoozeReminder;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final class SnoozeReminderContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly LastResult $last,
        private readonly InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner snoozes reminder :id occurrence :occurrence until :until')]
    public function snoozes(string $id, string $occurrence, string $until): void
    {
        $reminder = ['id' => $id, 'occurrence' => $occurrence, 'snoozedUntil' => '2027-03-15T10:00:00+00:00'];
        $this->gateway->answers['SnoozeReminder'] = new Reply([
            'snoozeAutomationReminder' => ['reminder' => $reminder,
            'userErrors' => []],
        ]);
        $this->last->value = $this->pipelines->run(SnoozeReminder::class, new Input([
            'id' => $id,
            'occurrence' => $occurrence,
            'until' => $until,
        ]));
    }

    #[Then('the reminder snooze is returned')]
    public function returnsReminder(): void
    {
        Assert::eq($this->last->value, new Reply([
            'reminder' => ['id' => 'r1',
            'occurrence' => 'o1',
            'snoozedUntil' => '2027-03-15T10:00:00+00:00'],
        ]));
    }

    #[Then('the reminder request is refused as invalid input')]
    public function refusesBadInstant(): void
    {
        Assert::eq($this->last->value, new Problem(
            'invalid_input',
            'until must be an ISO 8601 date-time with Z or an explicit offset.'
        ));
    }
}
