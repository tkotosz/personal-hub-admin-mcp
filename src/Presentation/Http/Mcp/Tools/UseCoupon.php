<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\UseCoupon\UseCoupon as UseCouponUseCase;
use App\Domain\BrainMemoryId;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class UseCoupon implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'use_coupon';
    }

    public function description(): string
    {
        return 'The owner used a coupon: write the day on it (today unless usedOn says otherwise) and withdraw its '
            . 'reminder. Find couponId with list_coupons. The coupon stays in Brain, off the list of open ones. Safe '
            . 'to repeat: a coupon already used keeps its day. Only when the owner says it was used.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'couponId' => ['type' => 'string', 'pattern' => BrainMemoryId::OWNER_PATTERN],
                'usedOn' => ['type' => 'string', 'format' => 'date'],
            ],
            'required' => ['couponId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'couponId' => ['type' => 'string', 'pattern' => BrainMemoryId::OWNER_PATTERN],
                'title' => ['type' => 'string'],
                'usedOn' => ['type' => 'string'],
                'adminPath' => ['type' => 'string'],
                'actionId' => ['type' => ['string', 'null']],
                'reminderWithdrawn' => ['type' => 'boolean'],
            ],
            'required' => ['couponId', 'title', 'usedOn', 'adminPath', 'actionId', 'reminderWithdrawn'],
        ];
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function destructive(): bool
    {
        return true;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'UseCoupon';
    }

    public function moreOperations(): array
    {
        return ['ReadCoupon', 'WithdrawCouponReminder'];
    }

    public function useCase(): string
    {
        return UseCouponUseCase::class;
    }
}
