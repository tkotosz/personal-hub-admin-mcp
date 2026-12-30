<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListOrders\ListOrders as ListOrdersUseCase;
use App\Application\Shared\Inventory\InventoryInput;
use App\Presentation\Http\Mcp\Tool;

final class ListOrders implements Tool
{
    public function name(): string
    {
        return 'list_orders';
    }

    public function description(): string
    {
        return 'What the owner ordered online and still waits for, from the mails about it: the things, the total, '
            . 'where each parcel is, the pickup place, code and last day, and the day it should come (dueOn). For '
            . '"what am I waiting for", "has my order shipped", "what is my locker code". First come those that '
            . 'arrived and wait to be put away, then those to pick up. isLate: it should have been here by now. '
            . 'isStray: only its courier wrote, mayBelongTo has the orders it can be part of. needsLook: its mails '
            . 'could not be read in full. mailsWaiting: mails not read yet, more may come of them. closed true '
            . 'gives the ones put away, canceled or never come, the latest closed first, a page at a time. Things '
            . 'the owner already has are found with find_items.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'closed' => ['type' => 'boolean', 'default' => false],
                'first' => InventorySchema::between(1, InventoryInput::MAX_PAGE)
                    + ['default' => 20, 'description' => 'Of the closed ones; the open ones are all given.'],
                'after' => InventorySchema::text('The previous page\'s nextCursor.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'orders' => InventorySchema::listOf(InventorySchema::order()),
            'totalCount' => ['type' => 'integer'],
            'nextCursor' => InventorySchema::textOrNull(),
            'mailsWaiting' => InventorySchema::numberOrNull(),
        ]);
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
        return 'ListOrders';
    }

    public function useCase(): string
    {
        return ListOrdersUseCase::class;
    }
}
