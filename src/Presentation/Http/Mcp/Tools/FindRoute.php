<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\FindRoute\FindRoute as FindRouteUseCase;
use App\Application\Shared\Spots\SpotInput;
use App\Presentation\Http\Mcp\Tool;

final class FindRoute implements Tool
{
    public function name(): string
    {
        return 'find_route';
    }

    public function description(): string
    {
        return 'Look up marked bike and hiking routes in OpenStreetMap by a part of their name or by the short '
            . 'name on their signs, around and between some points, such as the start and the end. Take the '
            . 'points from find_on_map, never from memory. At most fifty, by name; the mapIds are for '
            . 'set_spot_route. A long route comes in several parts, sometimes with variants, such as one on '
            . 'each bank of a river: pick one variant and give its parts in the order they are gone. from, to '
            . 'and the area (south, west, north and east, in degrees) say where each part lies. When nothing is '
            . 'found, try the short name or the local name.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => InventorySchema::text(
                    'A part of the name, or the short name: Heron River Trail, HR1.',
                    SpotInput::MAX_QUERY,
                ),
                'near' => InventorySchema::listOf(SpotSchema::point()) + [
                    'minItems' => 1,
                    'maxItems' => SpotInput::MAX_NEAR,
                    'description' => 'The start and the end, or one point it goes through.',
                ],
            ],
            'required' => ['query', 'near'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        $text = InventorySchema::textOrNull();
        $number = SpotSchema::numberOrNull();

        return InventorySchema::record(['routes' => InventorySchema::listOf(InventorySchema::record([
            'mapId' => $text,
            'name' => $text,
            'ref' => $text + ['description' => 'The short name on its signs.'],
            'type' => $text + ['description' => 'What it is for: bicycle, mtb, hiking or foot.'],
            'from' => $text,
            'to' => $text,
            'south' => $number,
            'west' => $number,
            'north' => $number,
            'east' => $number,
        ]))]);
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
        return 'FindRoute';
    }

    public function useCase(): string
    {
        return FindRouteUseCase::class;
    }
}
