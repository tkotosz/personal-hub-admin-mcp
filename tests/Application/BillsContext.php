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

/** The steps the bills tools share: how the bills service answers, and what a refusal says. */
final readonly class BillsContext implements Context
{
    public function __construct(private LastResult $last, private InMemoryGateway $gateway)
    {
    }

    #[Given('the bills service is down')]
    public function down(): void
    {
        $unavailable = new Problem('unavailable', 'Hub could not complete this read. Try again later.');
        $reads = ['GetBillingMonth', 'ListBills', 'GetBill', 'ListStatements', 'GetStatement', 'GetBillCosts'];
        foreach ($reads as $read) {
            $this->gateway->answers[$read] = $unavailable;
        }
    }

    #[Given('the bills service refuses to :change with :code')]
    public function refuses(string $change, string $code): void
    {
        $this->gateway->answers[self::operation($change)] = BillsReplies::refused($change, $code);
    }

    #[Given('the bills service does not confirm to :change')]
    public function doesNotConfirm(string $change): void
    {
        $this->gateway->answers[self::operation($change)] = new Problem('uncertain', 'No answer came.');
    }

    #[Then('it is refused as :kind')]
    public function isRefused(string $kind): void
    {
        $result = $this->last->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::same($result->kind, $kind);
    }

    #[Then('it is refused as :kind, saying :text')]
    public function isRefusedSaying(string $kind, string $text): void
    {
        $this->isRefused($kind);
        $result = $this->last->value;
        Assert::isInstanceOf($result, Problem::class);
        Assert::contains($result->message, $text);
    }

    #[Then('the receipt says :text')]
    public function theReceiptSays(string $text): void
    {
        $result = $this->last->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::string($result->data['receipt']);
        Assert::contains($result->data['receipt'], $text);
    }

    #[Then('the bills service is asked nothing')]
    public function isAskedNothing(): void
    {
        Assert::same($this->gateway->calls, []);
    }

    #[Then('the bills service was asked once')]
    public function wasAskedOnce(): void
    {
        Assert::count($this->gateway->calls, 1);
    }

    #[Then('there is a next page')]
    public function thereIsANextPage(): void
    {
        $result = $this->last->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::same([$result->data['totalCount'], $result->data['nextCursor']], [30, 'next-page']);
    }

    #[Then('there is no next page')]
    public function thereIsNoNextPage(): void
    {
        $result = $this->last->value;
        Assert::isInstanceOf($result, Reply::class);
        Assert::null($result->data['nextCursor']);
    }

    private static function operation(string $change): string
    {
        return BillsReplies::CHANGES[$change][0] ?? throw new RuntimeException("Unknown change $change");
    }
}
