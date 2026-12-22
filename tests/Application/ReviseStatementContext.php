<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ReviseStatement\ReviseStatement;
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

final readonly class ReviseStatementContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service changes drafts')]
    public function works(): void
    {
        $this->gateway->answers['ReviseStatement'] = BillsReplies::done(
            'change the draft',
            BillsReplies::statement('statement-1', 'DRAFT'),
        );
    }

    #[When('the owner changes the message of :statement to :message')]
    public function changesTheMessage(string $statement, string $message): void
    {
        $this->run(['statementId' => $statement, 'message' => $message]);
    }

    #[When('the owner removes the message and the lines of :statement')]
    public function removes(string $statement): void
    {
        $this->run(['statementId' => $statement, 'message' => '', 'lines' => []]);
    }

    #[When('/^the owner revises "([^"]+)" with (.+)$/')]
    public function revisesInvalid(string $statement, string $problem): void
    {
        $this->run(['statementId' => $statement] + match ($problem) {
            'nothing' => [],
            'no bills' => ['bills' => []],
            'a line without a label' => ['lines' => [['amount' => 5]]],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the changed draft is shown')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same(
            $this->last->value->data['statement'],
            BillsReplies::wholeStatementRow('statement-1', 'DRAFT'),
        );
    }

    #[Then('the bills service was given only the message :message for :statement')]
    public function givenMessage(string $message, string $statement): void
    {
        Assert::same($this->gateway->calls, [
            ['ReviseStatement', ['id' => $statement, 'input' => ['message' => $message]]],
        ]);
    }

    #[Then('the bills service was given an empty message and no lines for :statement')]
    public function givenNothing(string $statement): void
    {
        Assert::same($this->gateway->calls, [
            ['ReviseStatement', ['id' => $statement, 'input' => ['lines' => [], 'message' => '']]],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ReviseStatement::class, new Input($input));
    }
}
