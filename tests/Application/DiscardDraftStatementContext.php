<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\DiscardDraftStatement\DiscardDraftStatement;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class DiscardDraftStatementContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service removes drafts')]
    public function works(): void
    {
        $this->gateway->answers['DiscardDraftStatement'] = BillsReplies::done(
            'remove the draft',
            BillsReplies::statement('statement-1', 'DRAFT'),
        );
    }

    #[When('the owner discards the draft :statement')]
    public function asks(string $statement): void
    {
        $this->run(['statementId' => $statement]);
    }

    #[Then('the removed draft is named')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same(
            $this->last->value->data['statement'],
            BillsReplies::statementRow('statement-1', 'DRAFT'),
        );
        Assert::same($this->gateway->calls, [['DiscardDraftStatement', ['id' => 'statement-1']]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(DiscardDraftStatement::class, new Input($input));
    }
}
