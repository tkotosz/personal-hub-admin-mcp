<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\AddItemNote\AddItemNote as AddItemNoteUseCase;
use App\Application\Shared\Inventory\InventoryInput;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class AddItemNote implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'add_item_note';
    }

    public function description(): string
    {
        return 'Add a note to one of the owner\'s things, or a web page (url with its title): exactly one of the '
            . 'two. A note is a plain fact of the thing itself, such as a repair under warranty, a delivery or '
            . 'a price. What is going on with it, decisions, and anything with a person, a place or a contract '
            . 'go into Brain instead, on the item\'s memory (brainMemory of get_item, then remember). A page is '
            . 'its product page, manual or support page: look its title up, do not guess it. To correct one, '
            . 'add the new one, then take off the old one with remove_item_entry. A repeat adds a second one.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'itemId' => InventorySchema::text('From find_items.'),
                'text' => InventorySchema::text('The note.', InventoryInput::MAX_NOTE),
                'url' => InventorySchema::webAddress(),
                'title' => InventorySchema::text('The page\'s own title, with url.', InventoryInput::MAX_LINK_TITLE),
            ],
            'required' => ['itemId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'item' => InventorySchema::namedItem(),
            'entry' => InventorySchema::entry(),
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
        return 'AddItemNote';
    }

    /** @return list<string> */
    public function moreOperations(): array
    {
        return ['AddItemLink'];
    }

    public function useCase(): string
    {
        return AddItemNoteUseCase::class;
    }
}
