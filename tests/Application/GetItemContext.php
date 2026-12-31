<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\GetItem\GetItem;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final readonly class GetItemContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    private const string MEMORY = 'owner/01a00000-0000-7000-8000-000000000001';

    #[Given('the inventory has the item :id')]
    public function has(string $id): void
    {
        $this->gateway->answers['GetItem'] = new Reply(['item' => InventoryReplies::wholeItem($id)]);
    }

    #[Given('the inventory has the item :id without an order')]
    public function hasWithoutOrder(string $id): void
    {
        $item = ['purchase' => null] + InventoryReplies::wholeItem($id);
        $this->gateway->answers['GetItem'] = new Reply(['item' => $item]);
    }

    #[Given('the inventory has the item :id without a weight')]
    public function hasWithoutWeight(string $id): void
    {
        $item = ['weight' => null, 'officialLink' => null, 'kits' => []] + InventoryReplies::wholeItem($id);
        $this->gateway->answers['GetItem'] = new Reply(['item' => $item]);
    }

    #[Given('the inventory has no such item')]
    public function hasNone(): void
    {
        $this->gateway->answers['GetItem'] = new Reply(['item' => null]);
    }

    #[Given('/^the brain (has .+ of the item|is down|gives an answer without memory|names a memory that cannot be)$/')]
    public function brain(string $answer): void
    {
        $memory = ['id' => self::MEMORY, 'kind' => 'NOTE', 'title' => 'The green tent', 'deletedAt' => null];
        $this->gateway->answers['FindItemMemory'] = match ($answer) {
            'has a memory of the item' => new Reply(['brainMemoryAt' => $memory]),
            'has a deleted memory of the item' => new Reply([
                'brainMemoryAt' => ['deletedAt' => '2026-05-01T08:00:00.000Z'] + $memory,
            ]),
            'has no memory of the item' => new Reply(['brainMemoryAt' => null]),
            'is down' => new Problem('unavailable', 'Hub could not complete this read.'),
            'gives an answer without memory' => new Reply(['other' => null]),
            'names a memory that cannot be' => new Reply(['brainMemoryAt' => ['id' => 'nobody/1'] + $memory]),
            default => throw new RuntimeException("Unknown answer $answer"),
        };
    }

    #[When('the owner opens the item :id')]
    public function opens(string $id): void
    {
        $this->run(['itemId' => $id]);
    }

    #[Then('the item is shown with its order, the order\'s papers and its other item')]
    public function isShown(): void
    {
        $item = $this->item();
        $facts = ['purchase' => $item['purchase']] + InventoryReplies::itemFacts('item-1');
        Assert::eq(array_intersect_key($item, $facts), $facts);
        Assert::same([$item['nextReminderAt'], $item['deletedAt']], ['2028-02-02T08:00:00.000Z', null]);
        Assert::same($item['purchase'], [
            'id' => 'order-1', 'shop' => 'Example Shop', 'seller' => 'Sample Partner', 'orderNumber' => 'A-1',
            'orderedOn' => '2026-02-27', 'orderLink' => 'https://shop.example/orders/A-1',
            'total' => ['amount' => '214.90', 'currency' => 'EUR'], 'adminPath' => '/inventory?purchase=order-1',
            'files' => [[
                'fileId' => 'file 1', 'name' => 'invoice.pdf', 'role' => 'RECEIPT', 'mediaType' => 'application/pdf',
                'documentPath' => '/ids/file%201',
            ]],
            'otherItems' => [
                ['id' => 'item-2', 'name' => 'Pegs', 'adminPath' => '/inventory?item=item-2', 'status' => 'LOST'],
            ],
        ]);
    }

    #[Then('the item is shown without an order')]
    public function isShownWithoutOrder(): void
    {
        Assert::null($this->item()['purchase']);
    }

    #[Then('it is said to be in the kit :kit')]
    public function isInKit(string $kit): void
    {
        Assert::same($this->item()['kits'], [
            ['id' => 'kit/1', 'name' => $kit, 'adminPath' => '/inventory/kits/kit%2F1'],
        ]);
    }

    #[Then('it has no weight, no official page and no kit')]
    public function hasNoWeight(): void
    {
        $item = $this->item();
        Assert::same([$item['weight'], $item['officialLink'], $item['kits']], [null, null, []]);
    }

    #[Then('its note and its file are shown with their IDs')]
    public function entriesAreShown(): void
    {
        Assert::same($this->item()['entries'], [
            InventoryReplies::note('entry-2', 'The zip was replaced under warranty.'),
            [
                'id' => 'entry-1', 'kind' => 'FILE', 'createdAt' => '2026-03-03T10:00:00.000Z', 'text' => null,
                'url' => null, 'title' => null,
                'file' => [
                    'fileId' => 'file-2', 'name' => 'manual.pdf', 'role' => 'MANUAL',
                    'mediaType' => 'application/pdf', 'documentPath' => '/ids/file-2',
                ],
            ],
        ]);
    }

    #[Then('its memory is :state, named with where to see it')]
    public function memoryIsNamed(string $state): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data['brainMemory'], [
            'state' => $state, 'memoryId' => self::MEMORY, 'kind' => 'NOTE', 'title' => 'The green tent',
            'adminPath' => '/brain/memories/' . self::MEMORY,
        ]);
    }

    #[Then('its memory is :state')]
    public function memoryIs(string $state): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data['brainMemory'], [
            'state' => $state, 'memoryId' => null, 'kind' => null, 'title' => null, 'adminPath' => null,
        ]);
    }

    #[Then('the brain was asked for the memory of :id')]
    public function brainWasAsked(string $id): void
    {
        Assert::same($this->gateway->calls, [
            ['GetItem', ['id' => $id]], ['FindItemMemory', ['address' => "hub://inventory/$id"]],
        ]);
    }

    /** @return array<mixed> */
    private function item(): array
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::isArray($this->last->value->data['item']);

        return $this->last->value->data['item'];
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(GetItem::class, new Input($input));
    }
}
