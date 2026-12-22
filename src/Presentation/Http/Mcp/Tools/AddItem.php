<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\AddItem\AddItem as AddItemUseCase;
use App\Presentation\Http\Mcp\Tool;

final class AddItem implements Tool
{
    public function name(): string
    {
        return 'add_item';
    }

    public function description(): string
    {
        return 'Add one thing the owner has without an order (a gift, an old thing, bought in a shop without '
            . 'papers), or one more item of a purchase that is there (purchaseId, from get_item). A new order '
            . 'goes in with add_purchase. Look with find_items first (status ANY), so that it is not there '
            . 'already: a repeat makes a second one. A category name that is not there yet makes a new '
            . 'category: take one from list_item_categories. After an uncertain result look with find_items '
            . 'before trying again.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                ...InventorySchema::itemFields(),
                'purchaseId' => InventorySchema::text('The order it came with.'),
            ],
            'required' => ['name'],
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
        return false;
    }

    public function idempotent(): bool
    {
        return false;
    }

    public function operation(): string
    {
        return 'AddItem';
    }

    public function useCase(): string
    {
        return AddItemUseCase::class;
    }
}
