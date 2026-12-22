<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\MarkStatementSent\MarkStatementSent;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class MarkStatementSentContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service marks statements sent')]
    public function works(): void
    {
        $this->answers('SENT');
    }

    #[Given('the bills service leaves the statement a draft')]
    public function leavesADraft(): void
    {
        $this->answers('DRAFT');
    }

    #[When('the owner approves :statement with the total :total and the message :message')]
    public function approves(string $statement, string $total, string $message): void
    {
        $this->run(['statementId' => $statement, 'approvedTotal' => (int)$total, 'message' => $message]);
    }

    #[When('/^the owner approves "([^"]+)" with (no total|a total in words|no message|an empty message)$/')]
    public function approvesInvalid(string $statement, string $problem): void
    {
        $this->run(['statementId' => $statement] + match ($problem) {
            'no total' => ['message' => 'Hello'],
            'a total in words' => ['approvedTotal' => 'all of it', 'message' => 'Hello'],
            'an empty message' => ['approvedTotal' => 104175, 'message' => " \n"],
            default => ['approvedTotal' => 104175],
        });
    }

    #[Then('the statement is shown as :status with the total :total')]
    public function shown(string $status, string $total): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data['statement'], BillsReplies::statementRow('statement-1', $status, [
            'total' => (int)$total, 'sentAt' => '2026-12-10T09:00:00.000Z',
        ]));
    }

    #[Then('the bills service was given the total :total and the message :message for :statement')]
    public function given(string $total, string $message, string $statement): void
    {
        Assert::same($this->gateway->calls, [['MarkStatementSent', [
            'id' => $statement, 'approvedTotal' => (int)$total, 'message' => $message,
        ]]]);
    }

    private function answers(string $status): void
    {
        $this->gateway->answers['MarkStatementSent'] = BillsReplies::done(
            'mark the statement sent',
            BillsReplies::statement('statement-1', $status, ['sentAt' => '2026-12-10T09:00:00.000Z']),
        );
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(MarkStatementSent::class, new Input($input));
    }
}
