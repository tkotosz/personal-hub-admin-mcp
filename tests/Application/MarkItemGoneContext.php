<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\MarkItemGone\MarkItemGone;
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

final readonly class MarkItemGoneContext implements Context
{
    public function __construct(
        private Pipelines $pipelines,
        private LastResult $last,
        private InMemoryGateway $gateway,
    ) {
    }

    #[Given('the inventory marks items gone')]
    public function works(): void
    {
        $this->gateway->answers['MarkItemGone'] = InventoryReplies::done('mark the item gone', [
            'item' => InventoryReplies::item('item-1', [
                'status' => 'SOLD', 'goneOn' => '2026-06-01',
                'goneAmount' => ['amount' => '80.00', 'currency' => 'EUR'],
            ]),
        ]);
    }

    #[When('the owner sold :item on :day for :amount :currency')]
    public function sold(string $item, string $day, string $amount, string $currency): void
    {
        $this->run([
            'itemId' => $item, 'status' => 'SOLD', 'on' => $day,
            'amount' => ['amount' => $amount, 'currency' => $currency],
        ]);
    }

    #[When('/^the owner marks "([^"]+)" gone with (.+)$/')]
    public function marksInvalid(string $item, string $problem): void
    {
        $this->run(['itemId' => $item] + match ($problem) {
            'no word on what became' => [],
            'still in use' => ['status' => 'IN_USE'],
            'a day that does not exist' => ['status' => 'LOST', 'on' => '2026-06-31'],
            'a refund without amount' => ['status' => 'RETURNED', 'amount' => ['currency' => 'EUR']],
            default => throw new RuntimeException("Unknown problem $problem"),
        });
    }

    #[Then('the item is shown as sold for :amount :currency')]
    public function shown(string $amount, string $currency): void
    {
        Assert::isInstanceOf($this->last->value, Reply::class);
        $item = $this->last->value->data['item'];
        Assert::isArray($item);
        Assert::same([$item['status'], $item['goneOn'], $item['goneAmount']], [
            'SOLD', '2026-06-01', ['amount' => $amount, 'currency' => $currency],
        ]);
    }

    #[Then('the inventory was given the sale of :item on :day for :amount :currency')]
    public function given(string $item, string $day, string $amount, string $currency): void
    {
        Assert::same($this->gateway->calls, [['MarkItemGone', ['input' => [
            'itemId' => $item, 'status' => 'SOLD', 'on' => $day,
            'amount' => ['amount' => $amount, 'currency' => $currency],
        ]]]]);
    }

    /** @param array<string, mixed> $input */
    private function run(array $input): void
    {
        $this->last->value = $this->pipelines->run(MarkItemGone::class, new Input($input));
    }
}
