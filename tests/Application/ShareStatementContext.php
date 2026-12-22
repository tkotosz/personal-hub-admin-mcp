<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ShareStatement\ShareStatement;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class ShareStatementContext implements Context
{
    private const array SHARE = ['url' => 'https://share.example.test/abc', 'expiresAt' => '2027-01-09T08:00:00.000Z'];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service makes links')]
    public function works(): void
    {
        $this->gateway->answers['ShareStatement'] = BillsReplies::done(
            'make the link',
            BillsReplies::statement('statement-1', 'SENT', ['share' => self::SHARE]),
        );
    }

    #[Given('the bills service makes no link')]
    public function noLink(): void
    {
        $this->gateway->answers['ShareStatement'] = BillsReplies::done(
            'make the link',
            BillsReplies::statement('statement-1', 'SENT'),
        );
    }

    #[When('the owner shares :statement')]
    public function asks(string $statement): void
    {
        $this->run(['statementId' => $statement]);
    }

    #[Then('the statement is shown with its link and when it expires')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same(
            $this->last->value->data['statement'],
            BillsReplies::statementRow('statement-1', 'SENT', ['share' => self::SHARE]),
        );
        Assert::same($this->gateway->calls, [['ShareStatement', ['id' => 'statement-1']]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ShareStatement::class, new Input($input));
    }
}
