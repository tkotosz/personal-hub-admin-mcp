<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use App\Tests\Support\TestClock;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Webmozart\Assert\Assert;

/** What the coupon tools share: the day, the coupon Brain has, what fails, and refusals. */
final class CouponsContext implements Context
{
    public const string COUPON = 'owner/cccccccc-0000-0000-0000-000000000001';
    public const string PAGE = '/coupons/cccccccc-0000-0000-0000-000000000001';
    public const array PROPERTIES = [
        'barcode' => '0012345678905', 'barcode_format' => 'ean13', 'minimum_spend' => 5000, 'paper_only' => true,
    ];

    /** The operations that change something. */
    private const array CHANGES = [
        'AddCoupon', 'MakeStore', 'LinkMemories', 'AddCouponNote', 'SetCouponReminder', 'UseCoupon',
        'WithdrawCouponReminder',
    ];

    public function __construct(
        private readonly TestClock $clock,
        private readonly InMemoryGateway $gateway,
        private readonly LastResult $lastResult,
    ) {
    }

    #[Given('today is :day')]
    public function todayIs(string $day): void
    {
        $this->clock->set("{$day}T09:00:00Z");
        $this->coupons([]);
        $this->gateway->answers['AddCoupon'] = BrainReplies::done(
            'createBrainMemory',
            'a-coupon',
            ['memory' => ['id' => self::COUPON]],
        );
        $this->gateway->answers['LinkMemories'] = BrainReplies::done('linkBrainMemories', 'a-link');
        $this->gateway->answers['AddCouponNote'] = BrainReplies::done('addBrainNote', 'a-note');
        $this->gateway->answers['UseCoupon'] = BrainReplies::done('changeBrainMemory', 'a-used');
        $this->gateway->answers['SetCouponReminder'] = self::reminder('createAutomationReminder', 'OPEN');
        $this->gateway->answers['WithdrawCouponReminder'] = self::reminder('withdrawAutomationReminder', 'CANCELLED');
    }

    #[Given('/^Brain has the coupon already, (whole|without .+|valid until another day)$/')]
    public function brainHasTheCoupon(string $state): void
    {
        $properties = $state === 'without a barcode' ? [] : self::PROPERTIES;
        $this->has(
            $properties,
            $state === 'valid until another day' ? '2026-01-21' : '2026-01-20',
            str_contains($state, 'its store') ? [] : [['type' => 'WITH', 'outgoing' => true]],
            str_contains($state, 'its note') ? [] : [['id' => 'owner/n-1']],
        );
    }

    #[Given('Brain has the coupon already, used on :day')]
    public function brainHasTheCouponUsed(string $day): void
    {
        $this->has(self::PROPERTIES + ['used_on' => $day], '2026-01-20', [], []);
    }

    #[Given('the list of coupons cannot be read')]
    public function theListCannotBeRead(): void
    {
        $this->gateway->answers['FindCoupons'] = $this->gateway->answers['ListCoupons']
            = new Problem('unavailable', 'down');
    }

    #[Then('the coupon is refused as :kind')]
    public function refused(string $kind): void
    {
        Assert::isInstanceOf($this->lastResult->value, Problem::class);
        Assert::same($this->lastResult->value->kind, $kind, $this->lastResult->value->message);
    }

    #[Then('the coupon is refused as :kind because :reason')]
    public function refusedBecause(string $kind, string $reason): void
    {
        $this->refused($kind);
        Assert::isInstanceOf($this->lastResult->value, Problem::class);
        Assert::contains($this->lastResult->value->message, $reason);
    }

    #[Then('nothing was changed')]
    public function nothingWasChanged(): void
    {
        Assert::same(array_intersect(BrainReplies::operations($this->gateway), self::CHANGES), []);
    }

    /** @param list<array<string, mixed>> $rows */
    private function coupons(array $rows): void
    {
        $this->gateway->answers['FindCoupons'] = $this->gateway->answers['ListCoupons']
            = new Reply(['brainMemories' => ['nodes' => $rows, 'totalCount' => count($rows)]]);
    }

    /**
     * @param array<string, mixed> $properties
     * @param list<array<string, mixed>> $links
     * @param list<array<string, mixed>> $notes
     */
    private function has(array $properties, string $to, array $links, array $notes): void
    {
        $title = 'Example store: 500 Ft off from 5000 Ft';
        $this->coupons([[
            'id' => self::COUPON,
            'title' => $title,
            // Brain answers in UTC: the days are the owner's
            'happenedFrom' => '2026-01-07T23:00:00.000Z',
            'happenedTo' => "{$to}T22:59:59.000Z",
            'properties' => $properties,
        ]]);
        $this->gateway->answers['ReadCoupon'] = new Reply(['brainMemory' => [
            'id' => self::COUPON,
            'kind' => 'COUPON',
            'title' => $title,
            'deletedAt' => null,
            'properties' => $properties,
            'notes' => $notes,
            'links' => $links,
        ]]);
    }

    private static function reminder(string $field, string $status): Reply
    {
        return new Reply([$field => [
            'reminder' => ['id' => 'r-1', 'status' => $status, 'nextAlert' => '2026-01-08T08:00:00Z'],
            'userErrors' => [],
        ]]);
    }
}
