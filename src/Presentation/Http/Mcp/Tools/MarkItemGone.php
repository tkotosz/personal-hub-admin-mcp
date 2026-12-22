<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\MarkItemGone\MarkItemGone as MarkItemGoneUseCase;
use App\Application\Shared\Inventory\InventoryInput;
use App\Presentation\Http\Mcp\Tool;

final class MarkItemGone implements Tool
{
    public function name(): string
    {
        return 'mark_item_gone';
    }

    public function description(): string
    {
        return 'Mark a thing the owner no longer has: RETURNED, SOLD, GIVEN_AWAY, THROWN_OUT, LOST or BROKEN. '
            . 'Only a return (its refund) and a sale (what it brought) take an amount. It stays there to be '
            . 'found, with its history. Refused when it is gone already; only Admin marks it in use again.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'itemId' => InventorySchema::text('From find_items.'),
                'status' => InventorySchema::oneOf(InventoryInput::GONE),
                'on' => InventorySchema::day('The day it went; today when left out.'),
                'amount' => InventorySchema::money('The refund of a return, or what a sale brought.'),
            ],
            'required' => ['itemId', 'status'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'item' => InventorySchema::itemFacts(),
        ]);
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
        return 'MarkItemGone';
    }

    public function useCase(): string
    {
        return MarkItemGoneUseCase::class;
    }
}
