<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\ListSourceItems\ListSourceItems;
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

final readonly class ListSourceItemsContext implements Context
{
    private const array ITEM = [
        'id' => 'item-1', 'source' => 'ferry-news', 'sourceItemId' => 'n-7', 'title' => 'New ferry line opens',
        'url' => 'https://news.example/ferry', 'publishedAt' => '2026-12-20T09:00:00.000Z',
        'firstSeenAt' => '2026-12-20T09:05:00.000Z', 'fields' => [['name' => 'category', 'values' => ['travel']]],
    ];

    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the sync service has the item :title, and more of them')]
    public function has(string $title): void
    {
        $this->gateway->answers['ListSourceItems'] = new Reply(['syncItems' => [
            'nodes' => [['title' => $title] + self::ITEM],
            'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'cursor-2'],
            'totalCount' => 7,
        ]]);
    }

    #[Given('the sync service gives another answer')]
    public function givesAnother(): void
    {
        $this->gateway->answers['ListSourceItems'] = new Reply(['syncItems' => null]);
    }

    #[When('the owner asks what came from :source since :day')]
    public function asksFor(string $source, string $day): void
    {
        $this->run(['source' => $source, 'since' => $day]);
    }

    #[When('the owner asks for the :count that came after :cursor')]
    public function asksFurther(int $count, string $cursor): void
    {
        $this->run(['first' => $count, 'after' => $cursor]);
    }

    #[When('/^the owner asks what came with (.+)$/')]
    public function asksWith(string $problem): void
    {
        $this->run(match ($problem) {
            'an empty source' => ['source' => ' '],
            'only a month' => ['since' => '2026-12'],
            'a page of 51' => ['first' => 51],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the item :title is listed with its fields, one of 7, and where the next page starts')]
    public function listed(string $title): void
    {
        Assert::eq($this->last->value, new Reply([
            'items' => [['title' => $title] + self::ITEM], 'totalCount' => 7, 'nextCursor' => 'cursor-2',
        ]));
    }

    #[Then('the sync service was asked for the first 20 of :source since the start of :day')]
    public function askedFor(string $source, string $day): void
    {
        Assert::eq($this->gateway->calls, [
            ['ListSourceItems', ['source' => $source, 'since' => "{$day}T00:00:00.000Z", 'first' => 20]],
        ]);
    }

    #[Then('the sync service was asked for the first :count after :cursor')]
    public function askedForMore(int $count, string $cursor): void
    {
        Assert::eq($this->gateway->calls, [['ListSourceItems', ['first' => $count, 'after' => $cursor]]]);
    }

    #[Then('the sync service is asked nothing')]
    public function askedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(ListSourceItems::class, new Input($input));
    }
}
