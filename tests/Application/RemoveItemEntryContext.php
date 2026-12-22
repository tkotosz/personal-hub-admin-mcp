<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\RemoveItemEntry\RemoveItemEntry;
use App\Domain\Input;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class RemoveItemEntryContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the inventory takes entries off')]
    public function works(): void
    {
        $this->gateway->answers['RemoveItemEntry'] = InventoryReplies::done(
            'take off the entry',
            ['item' => ['id' => 'item-1', 'name' => 'Tent']],
        );
    }

    #[When('the owner takes off the entry :entry')]
    public function takesOff(string $entry): void
    {
        $this->run(['entryId' => $entry]);
    }

    #[Then('the entry :entry is gone from the item, with where to see it')]
    public function isGone(string $entry): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data, [
            'removedEntryId' => $entry,
            'item' => ['id' => 'item-1', 'name' => 'Tent', 'adminPath' => '/inventory?item=item-1'],
        ]);
        Assert::same($this->gateway->variables, ['id' => $entry]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(RemoveItemEntry::class, new Input($input));
    }
}
