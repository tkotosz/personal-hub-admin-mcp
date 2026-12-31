<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetItem\GetItem as GetItemUseCase;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class GetItem implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'get_item';
    }

    public function description(): string
    {
        return 'Read one of the owner\'s things in full: its facts, price, warranty and return window, its '
            . 'purchase with the order\'s papers and other items, and its own notes, links and files (entries), '
            . 'the newest first, each with its ID, and the kits it is taken along in. A file is at documentPath '
            . 'in Admin. brainMemory is the memory that points to the item: what is going on with it, decisions, '
            . 'and anything with a person, a place or a contract are there (read_memory), and new ones go there. '
            . 'state NONE: there is no such memory; when there is something to say, make one with create_memory '
            . 'and the reference hub://inventory/<item id>. NOT_KNOWN: Brain did not answer, so do not make one. '
            . 'DELETED: the memory was deleted.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'itemId' => InventorySchema::text('From find_items.'),
            ],
            'required' => ['itemId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'item' => InventorySchema::wholeItem(),
            'brainMemory' => InventorySchema::brainMemory(),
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
        return 'GetItem';
    }

    /** @return list<string> */
    public function moreOperations(): array
    {
        return ['FindItemMemory'];
    }

    public function useCase(): string
    {
        return GetItemUseCase::class;
    }
}
