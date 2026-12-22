<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListStatements\ListStatements;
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

final readonly class ListStatementsContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    private const array SHARE = ['url' => 'https://share.example.test/abc', 'expiresAt' => '2027-01-09T08:00:00.000Z'];

    #[Given('the bills service lists a sent statement and has more')]
    public function sent(): void
    {
        $this->gateway->answers['ListStatements'] = new Reply(['statements' => BillsReplies::page([
            BillsReplies::statement('statement-1', 'SENT', [
                'sentAt' => '2026-12-10T09:00:00.000Z', 'share' => self::SHARE + ['fileId' => 'zip-1'],
            ]),
        ], true)]);
    }

    #[When('the owner lists the :status statements of :property')]
    public function lists(string $status, string $property): void
    {
        $this->run(['propertyId' => $property, 'status' => $status]);
    }

    #[When('the owner lists every statement')]
    public function listsAll(): void
    {
        $this->run([]);
    }

    #[When('/^the owner lists statements with (.+)$/')]
    public function listsInvalid(string $problem): void
    {
        $this->run(match ($problem) {
            'a status nobody knows' => ['status' => 'LOST'],
            'a page of 51' => ['first' => 51],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the statement is listed with its total, when it was sent and its link')]
    public function listed(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data['statements'], [
            BillsReplies::statementRow('statement-1', 'SENT', [
                'sentAt' => '2026-12-10T09:00:00.000Z', 'share' => self::SHARE,
            ]),
        ]);
    }

    #[Then('the bills service was asked for 12 :status statements of :property')]
    public function asked(string $status, string $property): void
    {
        Assert::same($this->gateway->calls, [['ListStatements', [
            'filter' => ['propertyId' => $property, 'status' => $status], 'first' => 12, 'after' => null,
        ]]]);
    }

    #[Then('the bills service was asked for 12 statements without a filter')]
    public function askedForAll(): void
    {
        Assert::same($this->gateway->calls, [
            ['ListStatements', ['filter' => null, 'first' => 12, 'after' => null]],
        ]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ListStatements::class, new Input($input));
    }
}
