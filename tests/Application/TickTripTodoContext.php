<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\TickTripTodo\TickTripTodo;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class TickTripTodoContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the trips service ticks to-dos')]
    public function ticks(): void
    {
        $this->gateway->answers['TickTripTodo'] = PlanReplies::done('tick the to-do', ['plan' => PlanReplies::plan()]);
    }

    #[When('/^the owner says that "([^"]*)" of "([^"]*)" is (ticked|done|not done|maybe)$/')]
    public function says(string $todo, string $trip, string $how): void
    {
        $this->run(['tripId' => $trip, 'todoId' => $todo] + match ($how) {
            'ticked' => [],
            'maybe' => ['isDone' => 'maybe'],
            default => ['isDone' => $how === 'done'],
        });
    }

    #[When('the owner says that a to-do of none is done')]
    public function saysOfNone(): void
    {
        $this->run(['todoId' => 'todo-3']);
    }

    #[When('the owner says that nothing of a trip is done')]
    public function saysNothing(): void
    {
        $this->run(['tripId' => 'trip/1']);
    }

    #[Then('the to-do is shown, with those of the trip that are still open')]
    public function isShown(): void
    {
        Assert::eq($this->last->value, new Reply([
            'trip' => PlanReplies::TRIP_SHOWN, 'todo' => PlanReplies::DAYS_OFF_SHOWN,
            'stillOpen' => [PlanReplies::TICKETS_SHOWN, PlanReplies::BED_SHOWN],
        ]));
    }

    #[Then('/^the trips service was told that "([^"]+)" of "([^"]+)" is (done|not done)$/')]
    public function wasTold(string $todo, string $trip, string $how): void
    {
        Assert::eq($this->gateway->calls, [
            ['TickTripTodo', ['tripId' => $trip, 'todoId' => $todo, 'isDone' => $how === 'done']],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(TickTripTodo::class, new Input($input));
    }
}
