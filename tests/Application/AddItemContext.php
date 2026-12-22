<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AddItem\AddItem;
use App\Domain\Input;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class AddItemContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the inventory adds items')]
    public function works(): void
    {
        $this->gateway->answers['AddItem'] = InventoryReplies::done(
            'add the item',
            ['item' => InventoryReplies::item('item-1')],
        );
    }

    #[When('the owner adds a tent they got as a gift in :year')]
    public function addsGift(string $year): void
    {
        $this->run(['name' => 'Tent', 'acquired' => 'GIFT', 'acquiredOn' => $year, 'brand' => null]);
    }

    #[When('the owner adds a tent to the order :order')]
    public function addsToOrder(string $order): void
    {
        $this->run(['name' => 'Tent', 'purchaseId' => $order]);
    }

    #[When('/^the owner adds a tent with (.+)$/')]
    public function addsInvalid(string $problem): void
    {
        $this->run(match ($problem) {
            'no name' => ['name' => null],
            'an empty order' => ['purchaseId' => ''],
            'a month that is none' => ['acquiredOn' => '2019-13'],
            'none of it' => ['quantity' => 0],
            default => throw new RuntimeException("Unknown problem $problem"),
        } + ['name' => 'Tent']);
    }

    #[Then('the inventory was given only what was said about the gift from :year')]
    public function givenGift(string $year): void
    {
        Assert::same($this->gateway->calls, [
            ['AddItem', ['input' => ['name' => 'Tent', 'acquired' => 'GIFT', 'acquiredOn' => $year]]],
        ]);
    }

    #[Then('the inventory was given the tent for the order :order')]
    public function givenForOrder(string $order): void
    {
        Assert::same($this->gateway->calls, [['AddItem', ['input' => ['name' => 'Tent', 'purchaseId' => $order]]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(AddItem::class, new Input($input));
    }
}
