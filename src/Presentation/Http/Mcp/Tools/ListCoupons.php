<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListCoupons\ListCoupons as ListCouponsUseCase;
use App\Domain\BrainMemoryId;
use App\Presentation\Http\Mcp\Tool;

final class ListCoupons implements Tool
{
    public function name(): string
    {
        return 'list_coupons';
    }

    public function description(): string
    {
        return 'The coupons still to use: not used yet and their last day not over, the ones valid today first, then '
            . 'the first to end. Use it when the owner asks which coupons there are, or goes shopping, and to find the '
            . 'couponId for use_coupon.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'today' => ['type' => 'string'],
                'coupons' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'couponId' => ['type' => 'string', 'pattern' => BrainMemoryId::OWNER_PATTERN],
                            'title' => ['type' => 'string'],
                            'validFrom' => ['type' => ['string', 'null']],
                            'validTo' => ['type' => ['string', 'null']],
                            'validToday' => ['type' => 'boolean'],
                            'barcode' => ['type' => ['string', 'null']],
                            'minimumSpend' => ['type' => ['integer', 'null']],
                            'paperOnly' => ['type' => ['boolean', 'null']],
                            'adminPath' => ['type' => 'string'],
                        ],
                        'required' => ['couponId', 'title', 'validFrom', 'validTo', 'validToday', 'adminPath'],
                    ],
                ],
            ],
            'required' => ['today', 'coupons'],
        ];
    }

    public function readOnly(): bool
    {
        return true;
    }

    public function destructive(): bool
    {
        return false;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'ListCoupons';
    }

    public function useCase(): string
    {
        return ListCouponsUseCase::class;
    }
}
