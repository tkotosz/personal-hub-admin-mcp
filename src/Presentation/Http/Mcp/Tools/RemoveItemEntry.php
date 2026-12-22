<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\RemoveItemEntry\RemoveItemEntry as RemoveItemEntryUseCase;
use App\Presentation\Http\Mcp\Tool;

final class RemoveItemEntry implements Tool
{
    public function name(): string
    {
        return 'remove_item_entry';
    }

    public function description(): string
    {
        return 'Take one note, link or file record off one of the owner\'s things, for good: read it with '
            . 'get_item first. A file itself stays in Files. To correct a note, add the new one with '
            . 'add_item_note first, then remove the old one.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'entryId' => InventorySchema::text('The ID of one of the entries of get_item.'),
            ],
            'required' => ['entryId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'removedEntryId' => ['type' => 'string'],
            'item' => InventorySchema::namedItem(),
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
        return 'RemoveItemEntry';
    }

    public function useCase(): string
    {
        return RemoveItemEntryUseCase::class;
    }
}
