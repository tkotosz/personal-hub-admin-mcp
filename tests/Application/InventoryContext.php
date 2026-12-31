<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use RuntimeException;
use Webmozart\Assert\Assert;

/** The steps the inventory tools share: how the inventory answers, and what it was asked. */
final readonly class InventoryContext implements Context
{
    public function __construct(private LastResult $last, private InMemoryGateway $gateway)
    {
    }

    #[Given('the inventory is down')]
    public function down(): void
    {
        foreach (['FindItems', 'GetItem', 'ListItemCategories', 'ListKits'] as $read) {
            $this->gateway->answers[$read] = new Problem('unavailable', 'Hub could not complete this read.');
        }
    }

    #[Given('the inventory refuses to :change with :code')]
    public function refuses(string $change, string $code): void
    {
        [$operation, $field] = self::change($change);
        $this->gateway->answers[$operation] = new Reply([$field => [
            'item' => null, 'purchase' => null, 'entry' => null, 'kit' => null,
            'userErrors' => [['path' => ['id'], 'code' => $code, 'message' => 'Made up for the test.']],
        ]]);
    }

    #[Given('the inventory does not confirm to :change')]
    public function doesNotConfirm(string $change): void
    {
        $this->gateway->answers[self::change($change)[0]] = new Problem('uncertain', 'No answer came.');
    }

    #[Then('the item is shown with its price, its order and where to see it')]
    public function itemIsShown(): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        Assert::same($this->last->value->data, ['item' => InventoryReplies::itemFacts('item-1')]);
    }

    #[Then('the inventory is asked nothing')]
    public function isAskedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    #[Then('the inventory was asked once')]
    public function wasAskedOnce(): void
    {
        Assert::count($this->gateway->calls, 1);
    }

    /** @return array{string, string} */
    private static function change(string $change): array
    {
        return InventoryReplies::CHANGES[$change] ?? throw new RuntimeException("Unknown change $change");
    }
}
