<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\Spots\SpotInput;
use App\Application\UpdateSpot\UpdateSpot as UpdateSpotUseCase;
use App\Presentation\Http\Mcp\Tool;

final class UpdateSpot implements Tool
{
    public function name(): string
    {
        return 'update_spot';
    }

    public function description(): string
    {
        return 'Change an idea (a place or route to visit); what is left out stays as it is. been true says that '
            . 'the owner was there: it leaves the map and is kept. isStarred true puts it under "Someday", false '
            . 'takes it off: only as the owner says. A new position comes from find_on_map, latitude and '
            . 'longitude together. note replaces the one there, null takes it away. removeReferences takes '
            . 'links off the spot. A new link is added with save_spot (addTo). Only the owner removes a spot, '
            . 'in Admin.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'id' => InventorySchema::text('From list_spots.'),
                'name' => InventorySchema::text(),
                'kind' => SpotSchema::kind(),
                ...SpotSchema::position(),
                'note' => ['anyOf' => [InventorySchema::text('', SpotInput::MAX_NOTE), ['type' => 'null']]],
                'been' => ['type' => 'boolean'],
                'isStarred' => ['type' => 'boolean'],
                'removeReferences' => InventorySchema::listOf(InventorySchema::text()) + [
                    'minItems' => 1,
                    'maxItems' => SpotInput::MAX_REFERENCES,
                    'description' => 'The ids of the references to take away.',
                ],
            ],
            'required' => ['id'],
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
        return 'UpdateSpot';
    }

    public function useCase(): string
    {
        return UpdateSpotUseCase::class;
    }
}
