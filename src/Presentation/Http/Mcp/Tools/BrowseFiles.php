<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\BrowseFiles\BrowseFiles as BrowseFilesUseCase;
use App\Application\BrowseFiles\Component\CheckFolder;
use App\Application\Shared\Files\FileInput;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class BrowseFiles implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'browse_files';
    }

    public function description(): string
    {
        return 'What is in a folder of the hub\'s files: its folders, and its files by name with their '
            . 'ids. Without a path the folders at the top. Use it to see what is there (what waits in '
            . 'inbox, which papers a folder has); to find a file by its words use search. The content '
            . 'of a file can\'t be read here: give the owner its adminPath.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'path' => InventorySchema::text('documents/2026. Left out: the top.', FileInput::MAX_PATH),
                'first' => InventorySchema::between(1, CheckFolder::MAX_PAGE) + ['default' => 50],
                'after' => InventorySchema::text('The previous page\'s nextCursor.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'path' => InventorySchema::textOrNull(),
            'folders' => InventorySchema::listOf(InventorySchema::record([
                'path' => InventorySchema::textOrNull(),
                'name' => InventorySchema::textOrNull(),
            ])),
            'files' => InventorySchema::listOf(InventorySchema::record([
                'id' => InventorySchema::textOrNull(),
                'name' => InventorySchema::textOrNull(),
                'size' => ['type' => ['number', 'null'], 'description' => 'In bytes.'],
                'mediaType' => InventorySchema::textOrNull(),
                'updatedAt' => InventorySchema::textOrNull(),
                'adminPath' => InventorySchema::textOrNull(),
            ])),
            'totalCount' => ['type' => 'integer', 'description' => 'Of the files.'],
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
        return 'BrowseFiles';
    }

    /** @return list<string> */
    public function moreOperations(): array
    {
        return ['ListTopFolders'];
    }

    public function useCase(): string
    {
        return BrowseFilesUseCase::class;
    }
}
