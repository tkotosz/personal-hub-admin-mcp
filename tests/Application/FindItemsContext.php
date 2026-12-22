<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\FindItems\FindItems;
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

final readonly class FindItemsContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the inventory finds two tents and has more')]
    public function twoTents(): void
    {
        $this->finds(['item-1', 'item-2'], true);
    }

    #[Given('the inventory finds its last tent')]
    public function lastTent(): void
    {
        $this->finds(['item-3'], false);
    }

    #[When('the owner looks for :words')]
    public function looksFor(string $words): void
    {
        $this->run(['words' => $words]);
    }

    #[When('the owner looks for :count gone items of :category in the :location from the page :page')]
    public function looksForGone(string $count, string $category, string $location, string $page): void
    {
        $this->run([
            'categoryId' => $category, 'location' => $location, 'status' => 'GONE', 'first' => (int)$count,
            'after' => $page,
        ]);
    }

    #[When('/^the owner looks for items with (.+)$/')]
    public function looksForInvalid(string $problem): void
    {
        $this->run(match ($problem) {
            'only spaces as words' => ['words' => '  '],
            'a status nobody knows' => ['status' => 'BORROWED'],
            'a page of 0' => ['first' => 0],
            'a page of 51' => ['first' => 51],
            'an empty page to start from' => ['after' => ''],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('both tents are listed with their price, their order and where to see them')]
    public function bothListed(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data['items'], [
            InventoryReplies::itemRow('item-1'), InventoryReplies::itemRow('item-2'),
        ]);
    }

    #[Then('the inventory was asked for 20 items in use with the words :words')]
    public function askedForWords(string $words): void
    {
        Assert::same($this->gateway->calls, [['FindItems', [
            'filter' => ['query' => $words, 'status' => 'IN_USE'], 'first' => 20, 'after' => null,
        ]]]);
    }

    #[Then('the inventory was asked for :count gone items of :category in the :location from the page :page')]
    public function askedForGone(string $count, string $category, string $location, string $page): void
    {
        Assert::same($this->gateway->variables, [
            'filter' => ['categoryId' => $category, 'location' => $location, 'status' => 'GONE'],
            'first' => (int)$count,
            'after' => $page,
        ]);
    }

    /** @param list<string> $ids */
    private function finds(array $ids, bool $more): void
    {
        $this->gateway->answers['FindItems'] = new Reply(['items' => [
            'nodes' => array_map(static fn(string $id): array => InventoryReplies::item($id), $ids),
            'pageInfo' => ['hasNextPage' => $more, 'endCursor' => 'next-page'],
            'totalCount' => 30,
        ]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(FindItems::class, new Input($input));
    }
}
