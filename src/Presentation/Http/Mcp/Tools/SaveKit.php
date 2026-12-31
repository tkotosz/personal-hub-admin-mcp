<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SaveKit\SaveKit as SaveKitUseCase;
use App\Application\Shared\Inventory\KitInput;
use App\Presentation\Http\Mcp\Tool;

final class SaveKit implements Tool
{
    public function name(): string
    {
        return 'save_kit';
    }

    public function description(): string
    {
        return 'Write one of the owner\'s kits whole: a new one, or a change of one (kitId and version). What is '
            . 'left out is not in it anymore, so for a change read it with list_kits first and give all of it '
            . 'back with the change made. describesItemId is describes.id. Leave out sums and isTaken, and the '
            . 'name, brand, model and weight of a line with an itemId (one with a part keeps its weight). For one'
            . ' more thing use add_to_kit. An item is in a kit once, unless as another part or for another '
            . 'variant. What the owner has is an itemId from find_items; a name in words is for what is not in '
            . 'the inventory, such as food. Show the owner a new kit, or a large change, before saving it.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'kitId' => InventorySchema::text('Of the kit to change, from list_kits.'),
                'version' => InventorySchema::between(1, KitInput::MAX_VERSION)
                    + ['description' => 'The one list_kits gave it with. Refused when it was changed since.'],
                ...KitSchema::kitGiven(),
            ],
            'required' => ['name'],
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
        return true;
    }

    public function idempotent(): bool
    {
        return false;
    }

    public function operation(): string
    {
        return 'SaveKit';
    }

    public function useCase(): string
    {
        return SaveKitUseCase::class;
    }
}
