<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\MergeSpots\MergeSpots as MergeSpotsUseCase;
use App\Presentation\Http\Mcp\Tool;

final class MergeSpots implements Tool
{
    public function name(): string
    {
        return 'merge_spots';
    }

    public function description(): string
    {
        return 'Make one of two ideas that turn out to be the same place. keep gets the links of merge, its star, '
            . 'and what it lacks itself; merge is gone, for good. Only when it is sure that they are one place: a '
            . 'waterfall in a park is a spot of its own. Else ask the owner.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'keep' => InventorySchema::text('The id of the spot that stays, from list_spots.'),
                'merge' => InventorySchema::text('The id of the one that becomes part of it.'),
            ],
            'required' => ['keep', 'merge'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['spot' => SpotSchema::spot()]);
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
        return 'MergeSpots';
    }

    public function useCase(): string
    {
        return MergeSpotsUseCase::class;
    }
}
