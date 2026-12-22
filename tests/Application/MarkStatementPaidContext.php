<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\MarkStatementPaid\MarkStatementPaid;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class MarkStatementPaidContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service marks statements paid')]
    public function works(): void
    {
        $this->gateway->answers['MarkStatementPaid'] = BillsReplies::done(
            'mark the statement paid',
            BillsReplies::statement('statement-1', 'PAID', ['paidAt' => '2026-12-15T09:00:00.000Z']),
        );
    }

    #[When('the owner says :statement was paid')]
    public function asks(string $statement): void
    {
        $this->run(['statementId' => $statement]);
    }

    #[Then('the statement is shown as paid')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same(
            $this->last->value->data['statement'],
            BillsReplies::statementRow('statement-1', 'PAID', ['paidAt' => '2026-12-15T09:00:00.000Z']),
        );
        Assert::same($this->gateway->calls, [['MarkStatementPaid', ['id' => 'statement-1']]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(MarkStatementPaid::class, new Input($input));
    }
}
