<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\AddCoupon\AddCoupon as AddCouponUseCase;
use App\Application\AddCoupon\Component\CheckCoupon;
use App\Domain\BrainMemoryId;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class AddCoupon implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'add_coupon';
    }

    public function description(): string
    {
        return 'Keep a store\'s coupon (on paper or in an app) and set its reminder, so that it is used before '
            . 'it ends. Give what the coupon says; ask the owner when a day cannot be read. The store is found '
            . 'by its name, or made. The reminder alerts at 09:00 on the first valid day, every Saturday, two '
            . 'days before the end and on the last day. Safe to repeat: the same coupon is found by its barcode'
            . ' and its days, and only what is missing is done (alreadyThere says so). Tell the owner the '
            . 'title, the days and alertDays. Not for online codes or gift cards.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'store' => [
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => CheckCoupon::MAX_STORE,
                    'description' => 'The chain\'s short name, as the owner says it.',
                ],
                'gives' => [
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => CheckCoupon::MAX_GIVES,
                    'description' => 'What it gives and from how much, short: 500 Ft off from 5000 Ft.',
                ],
                'validFrom' => [
                    'type' => 'string',
                    'format' => 'date',
                    'description' => 'The first valid day; today when the coupon names none.',
                ],
                'validTo' => ['type' => 'string', 'format' => 'date', 'description' => 'The last valid day.'],
                'barcode' => [
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => CheckCoupon::MAX_BARCODE,
                    'description' => 'What the barcode holds, decoded where possible, else the number printed at it. '
                        . 'Needs barcodeFormat.',
                ],
                'barcodeFormat' => ['type' => 'string', 'enum' => CheckCoupon::FORMATS],
                'minimumSpend' => ['type' => 'integer', 'minimum' => 0, 'description' => 'In forints.'],
                'paperOnly' => [
                    'type' => 'boolean',
                    'description' => 'true when copies are not accepted; false only when a till has taken it from the '
                        . 'phone. Left out: not known, and the alerts say to take the paper.',
                ],
                'conditions' => [
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => CheckCoupon::MAX_CONDITIONS,
                    'description' => 'The rest of what it says: which stores, once only, what is left out.',
                ],
            ],
            'required' => ['store', 'gives', 'validTo'],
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
                'validFrom' => ['type' => 'string'],
                'validTo' => ['type' => 'string'],
                'alreadyThere' => ['type' => 'boolean'],
                'adminPath' => ['type' => 'string'],
                'alertDays' => ['type' => 'array', 'items' => ['type' => 'string']],
                'reminder' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => ['string', 'null']],
                        'status' => ['type' => ['string', 'null']],
                        'nextAlert' => ['type' => ['string', 'null']],
                    ],
                ],
                'steps' => BrainSchema::steps(),
            ],
            'required' => [
                'couponId',
                'title',
                'validFrom',
                'validTo',
                'alreadyThere',
                'adminPath',
                'alertDays',
                'reminder',
                'steps',
            ],
        ];
    }

    public function readOnly(): bool
    {
        return false;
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
        return 'AddCoupon';
    }

    public function moreOperations(): array
    {
        return [
            'FindCoupons', 'ReadCoupon', 'FindStores', 'MakeStore', 'LinkMemories', 'AddCouponNote',
            'SetCouponReminder',
        ];
    }

    public function useCase(): string
    {
        return AddCouponUseCase::class;
    }
}
