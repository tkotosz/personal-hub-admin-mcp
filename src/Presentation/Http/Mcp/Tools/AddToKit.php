<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\AddToKit\AddToKit as AddToKitUseCase;
use App\Presentation\Http\Mcp\Tool;

final class AddToKit implements Tool
{
    public function name(): string
    {
        return 'add_to_kit';
    }

    public function description(): string
    {
        return 'Put one more thing into one of the owner\'s kits, at the end of a group; the rest stays as it '
            . 'is. For "add the new stove to bikepacking". The kit and the names of its groups, bags and '
            . 'variants come from list_kits, the item from find_items; a name in words is for what is not in '
            . 'the inventory. A group that is not there yet is made. After an uncertain result look with '
            . 'list_kits before trying again.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'kitId' => InventorySchema::text('From list_kits.'),
                'group' => KitSchema::name('Its group, by its name: Kitchen.'),
                ...KitSchema::lineGiven(),
            ],
            'required' => ['kitId', 'group'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'kit' => KitSchema::whole(),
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
        return 'AddToKit';
    }

    public function useCase(): string
    {
        return AddToKitUseCase::class;
    }
}
