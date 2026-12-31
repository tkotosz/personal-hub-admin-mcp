<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListKits\ListKits as ListKitsUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ListKits implements Tool
{
    public function name(): string
    {
        return 'list_kits';
    }

    public function description(): string
    {
        return 'The owner\'s kits: what they take along (Bikepacking, Hiking) or what a bike is built of, with '
            . 'what it weighs. Without kitId all of them in short; with it that one whole: its things in groups '
            . '(lines), its bags, and the version that save_kit needs. sums has one entry for each variant '
            . '(Summer, Winter), or one without: carriedGrams is what is packed, wornGrams what is worn or fixed '
            . 'to the bike. carriedNotWeighed and wornNotWeighed count the lines without a weight: when they are '
            . 'not 0, the real weight is higher, so say so. Repeat the sums, never add lines up. The own weight '
            . 'of a bag is in them only when the bag is a line too. A weight is from the owner\'s SCALE, or only '
            . 'from the MAKER. isTaken false: the item is gone or deleted, so it is not counted.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'kitId' => InventorySchema::text('To read one whole.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'kits' => InventorySchema::orNull(InventorySchema::listOf(KitSchema::brief())),
            'kit' => InventorySchema::orNull(KitSchema::whole()),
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
        return 'ListKits';
    }

    public function useCase(): string
    {
        return ListKitsUseCase::class;
    }
}
