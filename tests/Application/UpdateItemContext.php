<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\UpdateItem\UpdateItem;
use App\Domain\Input;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class UpdateItemContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the inventory changes items')]
    public function works(): void
    {
        $this->gateway->answers['UpdateItem'] = InventoryReplies::done(
            'change the item',
            ['item' => InventoryReplies::item('item-1')],
        );
    }

    #[When('the owner moves :item to the :location and clears its price')]
    public function moves(string $item, string $location): void
    {
        $this->run(['itemId' => $item, 'location' => $location, 'price' => null]);
    }

    #[When('the owner takes :item off its order')]
    public function takesOffOrder(string $item): void
    {
        $this->run(['itemId' => $item, 'purchaseId' => null]);
    }

    #[When('/^the owner weighs "([^"]+)" at (\d+) grams and takes off its official page$/')]
    public function weighs(string $item, string $grams): void
    {
        $this->run(['itemId' => $item] + self::weighed($grams));
    }

    #[When('/^the owner changes "([^"]*)" with (.+)$/')]
    public function changesInvalid(string $item, string $problem): void
    {
        $this->run(['itemId' => $item] + match ($problem) {
            'nothing' => [],
            'a day that does not exist' => ['warrantyUntil' => '2027-02-29'],
            'an amount below zero' => ['price' => ['amount' => '-1']],
            'an empty order' => ['purchaseId' => ''],
            'a weight of nobody' => ['weight' => ['grams' => 1450]],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the inventory was given the :location and a cleared price for :item, and nothing else')]
    public function givenMove(string $location, string $item): void
    {
        Assert::same($this->gateway->calls, [
            ['UpdateItem', ['id' => $item, 'input' => ['location' => $location, 'price' => null]]],
        ]);
    }

    #[Then('the inventory was given only a cleared order for :item')]
    public function givenClearedOrder(string $item): void
    {
        Assert::same($this->gateway->calls, [['UpdateItem', ['id' => $item, 'input' => ['purchaseId' => null]]]]);
    }

    #[Then('/^the inventory was given only (\d+) grams and no official page for "([^"]+)"$/')]
    public function givenWeight(string $grams, string $item): void
    {
        Assert::same($this->gateway->calls, [['UpdateItem', ['id' => $item, 'input' => self::weighed($grams)]]]);
    }

    /** @return array<string, mixed> */
    private static function weighed(string $grams): array
    {
        return ['weight' => ['grams' => (int)$grams, 'from' => 'SCALE'], 'officialLink' => null];
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(UpdateItem::class, new Input($input));
    }
}
