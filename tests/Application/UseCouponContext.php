<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\UseCoupon\UseCoupon;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use App\Infrastructure\InMemoryGateway;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

final class UseCouponContext implements Context
{
    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly LastResult $lastResult,
        private readonly InMemoryGateway $gateway,
    ) {
    }

    #[Given('the coupon has no reminder')]
    public function hasNoReminder(): void
    {
        $this->gateway->answers['WithdrawCouponReminder'] = new Reply(['withdrawAutomationReminder' => [
            'reminder' => null,
            'userErrors' => [[
                'path' => ['sourceRevision'],
                'code' => 'INVALID_REMINDER',
                'message' => 'Missing reminder or stale update.',
            ]],
        ]]);
    }

    #[Given('marking it used fails')]
    public function markingFails(): void
    {
        $this->gateway->answers['UseCoupon'] = new Problem('uncertain', 'No answer.');
    }

    #[Given('withdrawing the reminder fails')]
    public function withdrawingFails(): void
    {
        $this->gateway->answers['WithdrawCouponReminder'] = new Problem('uncertain', 'No answer.');
    }

    #[When('the owner has used the coupon')]
    public function used(): void
    {
        $this->use(['couponId' => CouponsContext::COUPON]);
    }

    #[When('the owner has used the coupon on :day')]
    public function usedOn(string $day): void
    {
        $this->use(['couponId' => CouponsContext::COUPON, 'usedOn' => $day]);
    }

    #[When('/^the owner has used (the coupon tomorrow|the coupon on no real day|something without an id|a .+)$/')]
    public function usedWrong(string $what): void
    {
        $memory = ['kind' => 'COUPON', 'title' => 'x', 'deletedAt' => null, 'properties' => []];
        $answer = match ($what) {
            'a coupon Brain has not' => new Reply(['brainMemory' => null]),
            'a coupon that was deleted' => new Reply(['brainMemory' => ['deletedAt' => '2026-01-01'] + $memory]),
            'a note' => new Reply(['brainMemory' => ['kind' => 'NOTE'] + $memory]),
            'a coupon without its parts' => new Reply(['brainMemory' => ['properties' => null] + $memory]),
            'a coupon Brain can\'t read' => new Problem('unavailable', 'down'),
            default => null,
        };
        if ($answer !== null) {
            $this->gateway->answers['ReadCoupon'] = $answer;
        }
        $this->use(match ($what) {
            'the coupon tomorrow' => ['couponId' => CouponsContext::COUPON, 'usedOn' => '2026-01-08'],
            'the coupon on no real day' => ['couponId' => CouponsContext::COUPON, 'usedOn' => '2025-02-30'],
            'something without an id' => [],
            default => ['couponId' => CouponsContext::COUPON],
        });
    }

    #[Then(':day is written on it beside its other properties')]
    public function isWritten(string $day): void
    {
        Assert::same($this->asked('UseCoupon'), [['input' => [
            'memoryId' => CouponsContext::COUPON,
            'properties' => ['used_on' => $day] + CouponsContext::PROPERTIES,
            'reason' => 'used the coupon',
            'context' => 'Admin MCP',
        ]]]);
    }

    #[Then('nothing is written on it')]
    public function nothingIsWritten(): void
    {
        Assert::same($this->asked('UseCoupon'), []);
    }

    #[Then('its reminder is withdrawn')]
    public function isWithdrawn(): void
    {
        Assert::same($this->asked('WithdrawCouponReminder'), [
            ['key' => 'coupon:' . CouponsContext::COUPON, 'sourceRevision' => 1],
        ]);
    }

    #[Then('its reminder is left alone')]
    public function isLeftAlone(): void
    {
        Assert::same($this->asked('WithdrawCouponReminder'), []);
    }

    #[Then('I am told it was used on :day')]
    public function told(string $day): void
    {
        Assert::eq($this->lastResult->value, new Reply([
            'couponId' => CouponsContext::COUPON,
            'title' => 'Example store: 500 Ft off from 5000 Ft',
            'usedOn' => $day,
            'adminPath' => CouponsContext::PAGE,
            'actionId' => $this->asked('UseCoupon') === [] ? null : 'a-used',
            'reminderWithdrawn' => true,
        ]));
    }

    #[Then('I am told that it had no reminder')]
    public function toldNoReminder(): void
    {
        Assert::isInstanceOf($this->lastResult->value, Reply::class);
        Assert::false($this->lastResult->value->data['reminderWithdrawn']);
    }

    /** @param array<string, mixed> $input */
    private function use(array $input): void
    {
        $this->lastResult->value = $this->pipelines->run(UseCoupon::class, new Input($input));
    }

    /** @return list<array<string, mixed>> what an operation was asked, each time */
    private function asked(string $operation): array
    {
        return array_column(
            array_filter($this->gateway->calls, static fn(array $call): bool => $call[0] === $operation),
            1,
        );
    }
}
