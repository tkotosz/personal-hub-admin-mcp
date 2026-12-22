<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListBills\ListBills;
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

final readonly class ListBillsContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the bills service lists two bills and has more')]
    public function twoBills(): void
    {
        $this->gateway->answers['ListBills'] = new Reply(['bills' => BillsReplies::page([
            BillsReplies::bill('bill-1'),
            BillsReplies::bill('bill-2', ['statement' => ['id' => 's-1', 'month' => '2026-12', 'status' => 'SENT']]),
        ], true)]);
    }

    #[Given('the bills service lists its last bill')]
    public function lastBill(): void
    {
        $this->gateway->answers['ListBills'] = new Reply([
            'bills' => BillsReplies::page([BillsReplies::bill('bill-3')]),
        ]);
    }

    #[When('the owner lists the water bills of :property waiting to be passed on')]
    public function listsWaiting(string $property): void
    {
        $this->run(['propertyId' => $property, 'type' => 'WATER', 'inStatement' => false]);
    }

    #[When('the owner lists :count bills from the page :page')]
    public function listsPage(string $count, string $page): void
    {
        $this->run(['first' => (int)$count, 'after' => $page]);
    }

    #[When('/^the owner lists bills with (.+)$/')]
    public function listsInvalid(string $problem): void
    {
        $this->run(match ($problem) {
            'a state nobody knows' => ['state' => 'LOST'],
            'a type nobody knows' => ['type' => 'COFFEE'],
            'a day that does not exist' => ['periodFrom' => '2026-02-30'],
            'a yes that is a word' => ['inStatement' => 'yes'],
            'a page of 0' => ['first' => 0],
            'a page of 51' => ['first' => 51],
            'an empty page to start from' => ['after' => ''],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('both bills are listed with their place, their statement and where to see them')]
    public function bothListed(): void
    {
        $place = ['state' => 'PARSED', 'propertyId' => 'flat-a', 'propertyName' => 'Flat A', 'personal' => false];
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data['bills'], [
            BillsReplies::billRow('bill-1') + $place + ['statement' => null],
            BillsReplies::billRow('bill-2') + $place
                + ['statement' => ['id' => 's-1', 'month' => '2026-12', 'status' => 'SENT']],
        ]);
    }

    #[Then('the bills service was asked for 20 water bills of :property waiting to be passed on')]
    public function askedForWaiting(string $property): void
    {
        Assert::same($this->gateway->calls, [['ListBills', [
            'filter' => ['propertyId' => $property, 'type' => 'WATER', 'inStatement' => false],
            'first' => 20,
            'after' => null,
        ]]]);
    }

    #[Then('the bills service was asked for :count bills from the page :page, without a filter')]
    public function askedForPage(string $count, string $page): void
    {
        Assert::same($this->gateway->variables, ['filter' => null, 'first' => (int)$count, 'after' => $page]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ListBills::class, new Input($input));
    }
}
