<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetStatement\GetStatement;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class GetStatementContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service has the draft statement :statement')]
    public function draft(string $statement): void
    {
        $this->gateway->answers['GetStatement'] = new Reply([
            'statement' => BillsReplies::statement($statement, 'DRAFT'),
        ]);
    }

    #[Given('the bills service has no statement of that name')]
    public function none(): void
    {
        $this->gateway->answers['GetStatement'] = new Reply(['statement' => null]);
    }

    #[When('the owner reads the statement :statement')]
    public function reads(string $statement): void
    {
        $this->run(['statementId' => $statement]);
    }

    #[Then('the statement is shown with its bills, lines, subtotals, total and message')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same(
            $this->last->value->data,
            ['statement' => BillsReplies::wholeStatementRow('statement-1', 'DRAFT')],
        );
    }

    #[Then('the bills service was asked for the statement :statement')]
    public function asked(string $statement): void
    {
        Assert::same($this->gateway->calls, [['GetStatement', ['id' => $statement]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(GetStatement::class, new Input($input));
    }
}
