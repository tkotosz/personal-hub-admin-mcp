<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\VoidStatement\VoidStatement;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class VoidStatementContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service voids statements')]
    public function works(): void
    {
        $this->gateway->answers['VoidStatement'] = BillsReplies::done(
            'void the statement',
            BillsReplies::statement('statement-1', 'VOID'),
        );
    }

    #[When('the owner voids :statement')]
    public function asks(string $statement): void
    {
        $this->run(['statementId' => $statement]);
    }

    #[Then('the statement is shown as void')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same(
            $this->last->value->data['statement'],
            BillsReplies::statementRow('statement-1', 'VOID'),
        );
        Assert::same($this->gateway->calls, [['VoidStatement', ['id' => 'statement-1']]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(VoidStatement::class, new Input($input));
    }
}
