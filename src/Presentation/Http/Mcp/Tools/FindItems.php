<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\FindItems\FindItems as FindItemsUseCase;
use App\Application\Shared\Inventory\InventoryInput;
use App\Presentation\Http\Mcp\Tool;

final class FindItems implements Tool
{
    public function name(): string
    {
        return 'find_items';
    }

    public function description(): string
    {
        return 'Find the owner\'s things (sports gear, appliances, electronics, tools) by words, category or '
            . 'location, the latest arrived first, a page at a time. Every word has to be in the name, brand, '
            . 'model, details, serial number, shop, seller, order number, category, location, notes, link '
            . 'titles or file names; case and accents do not matter. Only things still in use, unless status is '
            . 'GONE or ANY. Prefer it to search for things the owner has; get_item gives one in full, '
            . 'get_spending what they cost: never add up a page.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'words' => InventorySchema::text(),
                'categoryId' => InventorySchema::text('From list_item_categories.'),
                'location' => InventorySchema::text('As list_item_categories has it.', InventoryInput::MAX_SHORT_TEXT),
                'status' => InventorySchema::oneOf(InventoryInput::STATUS_FILTERS) + ['default' => 'IN_USE'],
                'first' => InventorySchema::between(1, InventoryInput::MAX_PAGE) + ['default' => 20],
                'after' => InventorySchema::text('The previous page\'s nextCursor.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'items' => InventorySchema::listOf(InventorySchema::item()),
            'totalCount' => ['type' => 'integer'],
            'nextCursor' => InventorySchema::textOrNull(),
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
        return 'FindItems';
    }

    public function useCase(): string
    {
        return FindItemsUseCase::class;
    }
}
