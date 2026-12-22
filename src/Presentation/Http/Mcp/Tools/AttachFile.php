<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\AttachFile\AttachFile as AttachFileUseCase;
use App\Application\Shared\Files\FileInput;
use App\Domain\BrainMemoryId;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class AttachFile implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'attach_file';
    }

    public function description(): string
    {
        return 'Record a file of the hub on one of the owner\'s things, on a purchase or on a memory: exactly '
            . 'one of itemId, purchaseId and memoryId. The invoice of an order goes on the purchase, so all its items '
            . 'have it. Move the file to its place first (move_file): the record keeps its path, so a file still in '
            . 'inbox/ is refused. Find a file\'s id with search (services: files): it is the documentId. A repeat '
            . 'records it a second time on an item or a purchase. Taken off an item with remove_item_entry '
            . '(entryId), off a memory with undo_memory_change (actionId), off a purchase only in Admin.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'fileId' => InventorySchema::text(),
                'itemId' => InventorySchema::text('From find_items.'),
                'purchaseId' => InventorySchema::text('From get_item.'),
                'memoryId' => ['type' => 'string', 'pattern' => BrainMemoryId::ANY_PATTERN],
                'role' => InventorySchema::oneOf(FileInput::ROLES) + [
                    'description' => 'What it is to the item or the purchase. When left out: OTHER on an item, '
                        . 'RECEIPT on a purchase. Not for a memory.',
                ],
            ],
            'required' => ['fileId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'attachedTo' => InventorySchema::record([
                'kind' => InventorySchema::oneOf(['ITEM', 'PURCHASE', 'MEMORY']),
                'id' => ['type' => 'string'],
                'name' => InventorySchema::textOrNull(),
                'adminPath' => ['type' => 'string'],
            ]),
            'file' => FileSchema::file(),
            'entryId' => InventorySchema::textOrNull(),
            'actionId' => InventorySchema::textOrNull(),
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
        return 'AttachItemFile';
    }

    /** @return list<string> */
    public function moreOperations(): array
    {
        return ['ReadFile', 'AttachPurchaseFile', 'AttachMemoryFile'];
    }

    public function useCase(): string
    {
        return AttachFileUseCase::class;
    }
}
