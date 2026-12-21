<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\CompleteReminder\CompleteReminder;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final class CompleteReminderContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly LastResult $last,
        private readonly InMemoryGateway $gateway,
    ) {
    }

    #[When('the owner completes reminder :id occurrence :occurrence')]
    public function completes(string $id, string $occurrence): void
    {
        $reminder = ['id' => $id, 'occurrence' => $occurrence, 'status' => 'DONE'];
        $this->gateway->answers['CompleteReminder'] = new Reply([
            'doneAutomationReminder' => ['reminder' => $reminder,
            'userErrors' => []],
        ]);
        $this->last->value = $this->pipelines->run(CompleteReminder::class, new Input([
            'id' => $id,
            'occurrence' => $occurrence,
        ]));
    }

    #[Then('the reminder completion is returned')]
    public function returnsReminder(): void
    {
        Assert::eq($this->last->value, new Reply([
            'reminder' => ['id' => 'r1',
            'occurrence' => 'o1',
            'status' => 'DONE'],
        ]));
    }

    #[When('the owner completes a stale reminder occurrence')]
    public function completesStale(): void
    {
        $this->gateway->answers['CompleteReminder'] = new Reply([
            'doneAutomationReminder' => ['reminder' => null,
            'userErrors' => [['code' => 'INVALID_REMINDER',
            'path' => ['occurrence']]]],
        ]);
        $this->last->value = $this->pipelines->run(CompleteReminder::class, new Input([
            'id' => 'r1',
            'occurrence' => 'old',
        ]));
    }

    #[Then('the reminder request is refused as a conflict')]
    public function refusesStale(): void
    {
        Assert::eq($this->last->value, new Problem(
            'conflict',
            'The reminder changed since it was read. Fetch it again and use its current occurrence token.'
        ));
    }
}
