<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AddPurchase\AddPurchase;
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

final readonly class AddPurchaseContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    private const array ORDER = [
        'shop' => 'Example Shop', 'seller' => 'Sample Partner', 'orderNumber' => 'A-1', 'orderedOn' => '2026-02-27',
        'total' => ['amount' => '214.90', 'currency' => 'EUR'], 'orderLink' => 'https://shop.example/orders/A-1',
        'items' => [
            ['name' => 'Tent', 'category' => 'Camping', 'price' => ['amount' => '199.90', 'currency' => 'EUR'],
                'warrantyMonths' => 24],
            ['name' => 'Pegs', 'quantity' => 12, 'price' => ['amount' => '3500']],
        ],
    ];

    #[Given('the inventory adds orders')]
    public function works(): void
    {
        $this->gateway->answers['AddPurchase'] = InventoryReplies::done('add the order', ['purchase' => [
            'id' => 'order-1', 'items' => [InventoryReplies::item('item-1')],
        ] + self::ORDER]);
    }

    #[When('the owner adds an order of a tent and pegs from :shop')]
    public function adds(string $shop): void
    {
        $this->run(['shop' => $shop] + self::ORDER);
    }

    #[When('/^the owner adds an order with (.+)$/')]
    public function addsInvalid(string $problem): void
    {
        $this->run(match ($problem) {
            'no shop' => ['shop' => null],
            'no items' => ['items' => null],
            'an empty list of items' => ['items' => []],
            'a day that does not exist' => ['orderedOn' => '2026-02-30'],
            'a second item without name' => ['items' => [['name' => 'Tent'], ['brand' => 'Sample Outdoor']]],
            'a price in words' => ['items' => [['name' => 'Tent', 'price' => ['amount' => 'cheap']]]],
            'a page that is none' => ['orderLink' => 'ftp://shop.example/A-1'],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + self::ORDER);
    }

    #[Then('the order and its item are shown with where to see them')]
    public function shown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data, [
            'purchase' => [
                'id' => 'order-1', 'shop' => 'Example Shop', 'seller' => 'Sample Partner', 'orderNumber' => 'A-1',
                'orderedOn' => '2026-02-27', 'orderLink' => 'https://shop.example/orders/A-1',
                'total' => ['amount' => '214.90', 'currency' => 'EUR'],
                'adminPath' => '/inventory?purchase=order-1',
            ],
            'items' => [InventoryReplies::itemRow('item-1')],
        ]);
    }

    #[Then('the inventory was given the order as it is')]
    public function given(): void
    {
        Assert::eq($this->gateway->calls, [['AddPurchase', ['input' => self::ORDER]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(AddPurchase::class, new Input($input));
    }
}
