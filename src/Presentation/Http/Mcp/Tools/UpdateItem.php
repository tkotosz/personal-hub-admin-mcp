<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\UpdateItem\UpdateItem as UpdateItemUseCase;
use App\Presentation\Http\Mcp\Tool;

final class UpdateItem implements Tool
{
    public function name(): string
    {
        return 'update_item';
    }

    public function description(): string
    {
        return 'Change the fields of one of the owner\'s things. A field left out stays as it is; a field given '
            . 'as null is cleared. purchaseId puts it on another purchase, null takes it off. A category name '
            . 'that is not there yet makes a new category: take one from list_item_categories. officialLink '
            . 'becomes one of its links; null only says that none is the official one. What the owner no longer '
            . 'has is marked with mark_item_gone, a note is added with add_item_note.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'itemId' => InventorySchema::text('From find_items.'),
                ...InventorySchema::changedFields(),
            ],
            'required' => ['itemId'],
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
        return 'UpdateItem';
    }

    public function useCase(): string
    {
        return UpdateItemUseCase::class;
    }
}
