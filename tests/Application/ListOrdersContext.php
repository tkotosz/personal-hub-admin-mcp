<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListOrders\ListOrders;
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

final readonly class ListOrdersContext implements Context
{
    private const array TENT = [
        'id' => 'order-1', 'shop' => 'Example Shop', 'orderNumber' => 'EX-100', 'orderedOn' => '2026-02-27',
        'dueOn' => '2026-03-02', 'arrivedOn' => null, 'status' => 'READY_TO_PICK_UP', 'isLate' => false,
        'needsLook' => false, 'isStray' => false, 'closedAt' => null,
        'total' => ['amount' => '204.90', 'currency' => 'EUR'],
        'products' => [[
            'name' => 'Tent', 'quantity' => 1, 'putAway' => false,
            'price' => ['amount' => '199.90', 'currency' => 'EUR'],
        ]],
        'parcels' => [[
            'number' => 'PX1', 'courier' => 'Sample Post', 'status' => 'READY_TO_PICK_UP', 'expectedOn' => null,
            'pickupPlace' => 'Sample Street 1', 'pickupCode' => '1234', 'pickupLastDay' => '2026-03-05',
            'deliveredOn' => null,
        ]],
        'mails' => [[
            'kind' => 'READY_TO_PICK_UP', 'subject' => 'Your parcel is here', 'sender' => 'post@example.com',
            'receivedAt' => '2026-03-02T09:00:00Z',
        ]],
        'mayBelongTo' => [],
    ];
    private const array STRAY = [
        'id' => 'order/2', 'shop' => 'Example Shop', 'orderNumber' => null, 'orderedOn' => '2026-03-01',
        'dueOn' => null, 'arrivedOn' => null, 'status' => 'SHIPPED', 'isLate' => false, 'needsLook' => true,
        'isStray' => true, 'closedAt' => null, 'total' => null, 'products' => [], 'parcels' => [], 'mails' => [],
        'mayBelongTo' => [['id' => 'order-1', 'shop' => 'Example Shop', 'orderNumber' => 'EX-100']],
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the inventory has a tent to pick up and a parcel of an unknown order, with 2 mails not read yet')]
    public function twoOpen(): void
    {
        $this->pending(['orders' => [
            self::TENT + ['purchase' => null], self::STRAY + ['purchase' => null],
        ], 'mailsWaiting' => 2]);
    }

    #[Given('the inventory has no open order')]
    public function noneOpen(): void
    {
        $this->pending(['orders' => [], 'mailsWaiting' => 0]);
    }

    #[Given('the inventory has 30 closed orders')]
    public function closedOnes(): void
    {
        $this->gateway->answers['ListOrders'] = new Reply(['closedOrders' => [
            'nodes' => [[
                'status' => 'PUT_AWAY', 'closedAt' => '2026-03-04T10:00:00Z', 'purchase' => ['id' => 'purchase-1'],
            ] + self::TENT],
            'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'next-page'],
            'totalCount' => 30,
        ]]);
    }

    #[Given('the inventory gives no list of orders')]
    public function noList(): void
    {
        $this->pending(['orders' => null, 'mailsWaiting' => 0]);
    }

    #[Given('the inventory does not say how many mails wait')]
    public function noCount(): void
    {
        $this->pending(['orders' => []]);
    }

    #[When('the owner asks what is still to come')]
    public function asksOpen(): void
    {
        $this->run([]);
    }

    #[When('the owner asks for the closed orders')]
    public function asksClosed(): void
    {
        $this->run(['closed' => true]);
    }

    #[When('the owner asks for :count closed orders from the page :page')]
    public function asksNextClosed(string $count, string $page): void
    {
        $this->run(['closed' => true, 'first' => (int)$count, 'after' => $page]);
    }

    #[When('/^the owner asks for orders with (.+)$/')]
    public function asksInvalid(string $problem): void
    {
        $this->run(match ($problem) {
            'a closed that is a word' => ['closed' => 'yes'],
            'a page of 0' => ['first' => 0],
            'a page of 51' => ['first' => 51],
            'an empty page to start from' => ['after' => ''],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the tent is listed with its parcel, its pickup code and its mail')]
    public function tentListed(): void
    {
        Assert::eq($this->orders()[0], self::TENT + ['purchaseId' => null, 'adminPath' => '/orders/order-1']);
        Assert::same($this->reply()->data['totalCount'], 2);
        Assert::null($this->reply()->data['nextCursor']);
    }

    #[Then('the parcel is listed with the order it may belong to')]
    public function strayListed(): void
    {
        Assert::eq($this->orders()[1], self::STRAY + ['purchaseId' => null, 'adminPath' => '/orders/order%2F2']);
    }

    #[Then('no order is listed')]
    public function noneListed(): void
    {
        Assert::same($this->orders(), []);
        Assert::same($this->reply()->data['totalCount'], 0);
    }

    #[Then('/^(\d+) mails wait to be read$/')]
    public function mailsWait(string $count): void
    {
        Assert::same($this->reply()->data['mailsWaiting'], (int)$count);
    }

    #[Then('the tent is listed as put away with its purchase')]
    public function closedListed(): void
    {
        Assert::eq($this->orders(), [[
            'status' => 'PUT_AWAY', 'closedAt' => '2026-03-04T10:00:00Z', 'purchaseId' => 'purchase-1',
            'adminPath' => '/orders/order-1',
        ] + self::TENT]);
        Assert::same($this->reply()->data['totalCount'], 30);
        Assert::null($this->reply()->data['mailsWaiting']);
    }

    #[Then('only the open orders were asked for')]
    public function askedOpen(): void
    {
        Assert::same($this->gateway->calls, [['ListOrders', ['closed' => false, 'first' => 20, 'after' => null]]]);
    }

    #[Then('/^(\d+) closed orders were asked for$/')]
    public function askedClosed(string $count): void
    {
        Assert::same($this->gateway->variables, ['closed' => true, 'first' => (int)$count, 'after' => null]);
    }

    #[Then('/^(\d+) closed orders were asked for from the page "([^"]+)"$/')]
    public function askedNextClosed(string $count, string $page): void
    {
        Assert::same($this->gateway->variables, ['closed' => true, 'first' => (int)$count, 'after' => $page]);
    }

    /** @param array<string, mixed> $pending */
    private function pending(array $pending): void
    {
        $this->gateway->answers['ListOrders'] = new Reply(['pendingOrders' => $pending]);
    }

    private function reply(): Reply
    {
        Assert::isInstanceOf($this->last->value, Reply::class);

        return $this->last->value;
    }

    /** @return array<mixed> */
    private function orders(): array
    {
        Assert::isArray($this->reply()->data['orders']);

        return $this->reply()->data['orders'];
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ListOrders::class, new Input($input));
    }
}
