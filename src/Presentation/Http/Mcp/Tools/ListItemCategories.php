<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListItemCategories\ListItemCategories as ListItemCategoriesUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ListItemCategories implements Tool
{
    public function name(): string
    {
        return 'list_item_categories';
    }

    public function description(): string
    {
        return 'List the categories of the owner\'s things and the locations in use, with how many items each '
            . 'has. Take these names when adding or changing an item, so that no near-duplicate is made; a '
            . 'category\'s id narrows find_items.';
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
        return InventorySchema::record([
            'categories' => InventorySchema::listOf(InventorySchema::record([
                'id' => InventorySchema::textOrNull(),
                'name' => InventorySchema::textOrNull(),
                'itemCount' => InventorySchema::numberOrNull(),
                'inUseCount' => InventorySchema::numberOrNull(),
            ])),
            'locations' => InventorySchema::listOf(InventorySchema::record([
                'name' => InventorySchema::textOrNull(),
                'itemCount' => InventorySchema::numberOrNull(),
            ])),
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
        return 'ListItemCategories';
    }

    public function useCase(): string
    {
        return ListItemCategoriesUseCase::class;
    }
}
